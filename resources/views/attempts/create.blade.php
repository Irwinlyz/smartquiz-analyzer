@extends('layouts.app')
@section('title','Play · '.$quiz->title)

@section('content')
@php
  $timeLimit = (int) ($quiz->time_limit_minutes ?? $quiz->duration_minutes ?? 0); // minutes
  $qs = $quiz->questions;
  // normalize data
  $normalized = $qs->map(function($q){
      $data = is_array($q->data) ? $q->data : (json_decode($q->data,true) ?? []);
      return [
        'id'       => $q->id,
        'type'     => $q->type,                 // 'mcq' | 'tf' | 'short'
        'scoring'  => $q->scoring ?? 'exact',   // add scoring so we can show checkboxes for partial
        'prompt'   => $data['prompt'] ?? $q->text ?? '',
        'options'  => $data['options'] ?? [],
      ];
  });
@endphp

<div class="container py-4">
  <!-- TOP BAR: back / progress / timer -->
  <div class="quiz-topbar card border-0 shadow-sm mb-3">
    <div class="quiz-topbar-inner">
      <button class="btn btn-light btn-icon" id="btnBack" type="button" title="Back">
        <i class="fa-solid fa-arrow-left"></i>
      </button>

      <div class="quiz-steps">
        <span id="stepNow">1</span>
        <span class="muted">/</span>
        <span id="stepTotal">{{ $normalized->count() }}</span>
      </div>

      <div class="quiz-timer badge rounded-pill" id="timerBadge" data-minutes="{{ $timeLimit }}">
        <i class="fa-regular fa-clock me-1"></i>
        <span id="timerText">{{ $timeLimit ? sprintf('%02d:00',$timeLimit) : '∞' }}</span>
      </div>
    </div>

    <div class="quiz-progress">
      <div id="progressBar"></div>
    </div>
  </div>

  <!-- QUESTION CARD -->
  <form action="{{ route('attempts.take',$quiz) }}" method="POST" id="playerForm" class="quiz-player card">
    @csrf
    <input type="hidden" id="activeIndex" value="0">
    <div id="playerData" class="d-none"
         data-questions='@json($normalized)'
         data-timelimit="{{ $timeLimit }}">
    </div>

    <div class="card-body">
      <div id="qCategory" class="quiz-category">Category : {{ ucfirst($quiz->title) }}</div>
      <div id="qPrompt" class="quiz-prompt">—</div>

      <!-- 2x2 options grid (radios or checkboxes). For short-answer we show an input. -->
      <div id="optionsGrid" class="options-grid d-none"></div>

      <div id="shortWrap" class="short-wrap d-none">
        <input type="text" class="form-control form-control-lg" id="shortInput">
      </div>
    </div>

    <div class="card-footer d-flex flex-wrap gap-2 justify-content-center">
      <button type="button" class="btn btn-outline-secondary" id="btnPrev">
        <i class="fa-solid fa-angle-left me-1"></i> Previous
      </button>

      <button type="button" class="btn btn-outline-secondary" id="btnUndo">
        <i class="fa-solid fa-rotate-left me-1"></i> Undo
      </button>

      <button type="button" class="btn btn-primary" id="btnNext">
        Next Question <i class="fa-solid fa-angle-right ms-1"></i>
      </button>

      <button type="submit" class="btn btn-success d-none" id="btnSubmit">
        Submit Answers
      </button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
  const questions = JSON.parse(document.getElementById('playerData').dataset.questions || '[]');
  const total = questions.length;
  const activeIndexEl = document.getElementById('activeIndex');

  const stepNowEl = document.getElementById('stepNow');
  const stepTotalEl = document.getElementById('stepTotal');
  stepTotalEl.textContent = total;

  const promptEl = document.getElementById('qPrompt');
  const optionsGrid = document.getElementById('optionsGrid');
  const shortWrap = document.getElementById('shortWrap');
  const shortInput = document.getElementById('shortInput');
  const progressBar = document.getElementById('progressBar');

  const btnPrev = document.getElementById('btnPrev');
  const btnNext = document.getElementById('btnNext');
  const btnUndo = document.getElementById('btnUndo');
  const btnSubmit = document.getElementById('btnSubmit');
  document.getElementById('btnBack').onclick = () => history.back();

  // answers store: { [questionId]: string | string[] }
  const answers = {};

  function render(i){
    if (i < 0 || i >= total) return;
    const q = questions[i];
    activeIndexEl.value = i;
    stepNowEl.textContent = (i+1).toString();

    // progress
    const pct = Math.round(((i) / total) * 100);
    progressBar.style.width = pct + '%';

    // prompt
    promptEl.textContent = q.prompt || '—';

    // build UI
    optionsGrid.innerHTML = '';
    shortWrap.classList.add('d-none');
    optionsGrid.classList.add('d-none');

    if (q.type === 'short') {
      shortWrap.classList.remove('d-none');
      shortInput.value = answers[q.id] ?? '';
    } else {
      optionsGrid.classList.remove('d-none');

      const opts = Array.isArray(q.options) ? q.options : [];

      // partial => checkboxes; otherwise radios
      const isPartial = (q.type === 'mcq' && q.scoring === 'partial');

      opts.forEach((opt, idx) => {
        const id = `q${q.id}_opt${idx}`;
        const wrap = document.createElement('label');
        wrap.className = 'option-tile';

        const input = document.createElement('input');
        input.type = isPartial ? 'checkbox' : 'radio';
        input.name = isPartial ? `answers[${q.id}][]` : `answers[${q.id}]`;
        input.value = String(idx);                // << POST INDEX, not text
        input.id = id;
        input.className = 'vh-radio';

        // restore previous selection
        if (isPartial) {
          const curr = Array.isArray(answers[q.id]) ? answers[q.id] : [];
          if (curr.includes(String(idx))) input.checked = true;
        } else {
          if ((answers[q.id] ?? null) === String(idx)) input.checked = true;
        }

        const mark = document.createElement('span');
        mark.className = 'check';

        const txt = document.createElement('span');
        txt.className = 'label';
        txt.textContent = opt;

        wrap.appendChild(input);
        wrap.appendChild(mark);
        wrap.appendChild(txt);
        optionsGrid.appendChild(wrap);

        // click behavior
        wrap.addEventListener('click', (ev) => {
          // clicking label toggles input; delay read until after default toggle
          setTimeout(() => {
            if (isPartial) {
              const curr = Array.isArray(answers[q.id]) ? answers[q.id] : [];
              if (input.checked) {
                if (!curr.includes(String(idx))) curr.push(String(idx));
              } else {
                const k = curr.indexOf(String(idx));
                if (k >= 0) curr.splice(k,1);
              }
              answers[q.id] = curr;
              // visual
              wrap.classList.toggle('selected', input.checked);
            } else {
              answers[q.id] = String(idx);
              // visual: single-select
              [...optionsGrid.querySelectorAll('.option-tile')].forEach(t => t.classList.remove('selected'));
              wrap.classList.add('selected');
            }
          }, 0);
        });

        if (input.checked) wrap.classList.add('selected');
      });
    }

    // controls
    btnPrev.disabled = (i === 0);
    const isLast = (i === total-1);
    btnNext.classList.toggle('d-none', isLast);
    btnSubmit.classList.toggle('d-none', !isLast);
  }

  function persistCurrent(){
    const i = parseInt(activeIndexEl.value, 10);
    const q = questions[i];
    if (!q) return;
    if (q.type === 'short') {
      answers[q.id] = shortInput.value || '';
    } else {
      const isPartial = (q.type === 'mcq' && q.scoring === 'partial');
      if (isPartial) {
        const checked = [...optionsGrid.querySelectorAll('input[type="checkbox"]:checked')]
          .map(el => String(el.value));
        answers[q.id] = checked;
      } else {
        const sel = optionsGrid.querySelector('input[type="radio"]:checked');
        if (sel) answers[q.id] = String(sel.value);
      }
    }
  }

  btnPrev.addEventListener('click', () => {
    persistCurrent();
    const i = parseInt(activeIndexEl.value, 10);
    render(i-1);
  });
  btnNext.addEventListener('click', () => {
    persistCurrent();
    const i = parseInt(activeIndexEl.value, 10);
    render(i+1);
  });
  btnUndo.addEventListener('click', () => {
    const i = parseInt(activeIndexEl.value, 10);
    const q = questions[i];
    if (!q) return;
    delete answers[q.id];
    if (q.type === 'short') {
      shortInput.value = '';
    } else {
      optionsGrid.querySelectorAll('input[type="radio"],input[type="checkbox"]').forEach(r => r.checked = false);
      optionsGrid.querySelectorAll('.option-tile').forEach(t => t.classList.remove('selected'));
    }
  });

  // on submit: inject hidden inputs for all answers (arrays -> multiple inputs)
  document.getElementById('playerForm').addEventListener('submit', (e) => {
    persistCurrent();
    document.querySelectorAll('.generated-answer').forEach(n => n.remove());

    Object.entries(answers).forEach(([qid, val]) => {
      if (Array.isArray(val)) {
        val.forEach(v => {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = `answers[${qid}][]`;
          input.value = v;                      // index
          input.className = 'generated-answer';
          e.target.appendChild(input);
        });
      } else {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = `answers[${qid}]`;
        input.value = val;                      // index
        input.className = 'generated-answer';
        e.target.appendChild(input);
      }
    });
  });

  // ===== TIMER =====
  const timerBadge = document.getElementById('timerBadge');
  const timerText  = document.getElementById('timerText');
  const minutes = parseInt(timerBadge.dataset.minutes || '0', 10); // 0 => unlimited
  if (minutes > 0) {
    let remaining = minutes * 60; // seconds
    const tick = () => {
      remaining--;
      if (remaining < 0) {
        document.getElementById('playerForm').submit();
        return;
      }
      const m = Math.floor(remaining/60);
      const s = remaining % 60;
      timerText.textContent = `${String(m).padStart(2,'0')}:${String(s).toString().padStart(2,'0')}`;
      if (remaining <= minutes*60*0.2) {
        timerBadge.classList.add('is-warning');
      }
    };
    tick();
    setInterval(tick, 1000);
  }

  // initial render
  render(0);
})();
</script>
@endpush
