@extends('layouts.app')

@section('title','Take Quiz')

@section('content')
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="fw-bold m-0">{{ $quiz->title }}</h1>
    <a href="{{ url('/assessment/quizzes') }}" class="btn btn-outline-secondary">Back</a>
  </div>

  <div class="alert alert-info" id="timerWrap" style="display:none;">
    <strong>Time left:</strong> <span id="timeLeft">--:--</span>
  </div>

  <form id="form">
    <div id="questions" class="vstack gap-3 mb-3">
      <div class="alert alert-light border">Loading questions…</div>
    </div>

    <div class="d-flex gap-2">
      <button type="button" class="btn btn-outline-secondary" onclick="saveProgress()">Save</button>
      <button type="submit" class="btn btn-success">Submit</button>
    </div>
  </form>
</div>

<script>
let attemptId = null;
let duration = {{ (int)($quiz->duration_minutes ?? 0) }};
let endsAt = null; // timestamp

async function api(url, opts={}) {
  await fetch('/sanctum/csrf-cookie', {credentials:'same-origin'});
  return fetch(url, {credentials:'same-origin', headers:{'Accept':'application/json','Content-Type':'application/json'}, ...opts});
}

function mmss(s){
  const m = Math.floor(s/60), ss = s%60;
  return `${String(m).padStart(2,'0')}:${String(ss).padStart(2,'0')}`;
}

function startTimer(){
  if(!duration) return;
  document.getElementById('timerWrap').style.display = '';
  const tick = ()=>{
    const left = Math.max(0, Math.floor((endsAt - Date.now())/1000));
    document.getElementById('timeLeft').textContent = mmss(left);
    if(left<=0) { document.getElementById('form').requestSubmit(); return; }
    setTimeout(tick, 1000);
  };
  tick();
}

function render(questions){
  const box = document.getElementById('questions');
  box.innerHTML = '';
  questions.forEach(q=>{
    const field = document.createElement('div');
    field.className = 'card';
    const body = document.createElement('div');
    body.className = 'card-body';
    body.innerHTML = `<h5 class="card-title mb-2">${q.text}</h5>`;
    if(q.type==='short'){
      body.innerHTML += `<input class="form-control" name="q_${q.id}" placeholder="Your answer">`;
    } else {
      (q.options || []).forEach(opt=>{
        const multiple = q.type==='mcq';
        const inputType = multiple ? 'checkbox' : 'radio';
        body.innerHTML += `
          <div class="form-check">
            <input class="form-check-input" type="${inputType}" name="q_${q.id}${multiple?'[]':''}" value="${opt.id}" id="o_${opt.id}">
            <label class="form-check-label" for="o_${opt.id}">${opt.text}</label>
          </div>`;
      });
    }
    field.appendChild(body);
    box.appendChild(field);
  });
}

function collect(){
  const data = {};
  document.querySelectorAll('#questions .card').forEach(card=>{
    const inputs = card.querySelectorAll('input');
    if(!inputs.length) return;
    const name = inputs[0].name.replace(/^q_/, '').replace(/\[\]$/, '');
    if(inputs[0].type==='text'){
      data[name] = inputs[0].value;
    } else {
      const checked = [...inputs].filter(i=>i.checked).map(i=>i.value);
      data[name] = checked.length>1 ? checked : (checked[0] ?? null);
    }
  });
  return data;
}

async function saveProgress(){
  if(!attemptId) return;
  const payload = { responses: collect() };
  await api(`/api/v1/attempts/${attemptId}/answers`, { method:'PATCH', body: JSON.stringify(payload) });
  alert('Saved!');
}

document.getElementById('form').addEventListener('submit', async (e)=>{
  e.preventDefault();
  const payload = { responses: collect() };
  const res = await api(`/api/v1/attempts/${attemptId}/finish`, { method:'POST', body: JSON.stringify(payload) });
  const json = await res.json();
  if(res.ok){
    window.location = `{{ url('/assessment/results/show') }}/${attemptId}`;
  }else{
    alert(json.message || 'Submit failed');
  }
});

async function init(){
  // 1) start attempt
  const start = await api(`/api/v1/quizzes/{{ $quiz->id }}/attempts`, { method:'POST' });
  const startJson = await start.json();
  attemptId = startJson.attempt.id;

  // 2) load questions
  const qres = await api(`/api/v1/quizzes/{{ $quiz->id }}/questions`);
  const qjson = await qres.json();
  render(qjson.data || qjson);

  // 3) timer
  if(duration){
    endsAt = Date.now() + (duration*60*1000);
    startTimer();
  }
}
document.addEventListener('DOMContentLoaded', init);
</script>
@endsection
