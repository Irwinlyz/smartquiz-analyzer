<form action="{{ $route }}" method="POST" class="card shadow-sm">
  @csrf
  @if(in_array($method ?? 'POST',['PUT','PATCH','DELETE'])) @method($method) @endif

  <div class="card-body">
    @if($errors->any())
      <div class="alert alert-danger">Please fix the errors below.</div>
    @endif

    {{-- Question Text --}}
    <div class="mb-3">
      <label class="form-label">Question Text <span class="text-danger">*</span></label>
      <textarea name="text" rows="3"
        class="form-control @error('text') is-invalid @enderror">{{ old('text', $question->text ?? '') }}</textarea>
      @error('text')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="row">
      {{-- Type --}}
      <div class="col-md-4 mb-3">
        <label class="form-label">Type</label>
        @php
          $currentType = old('type', $question->type ?? 'single'); // single|multiple|short
          $currentType = in_array($currentType, ['single','multiple','short']) ? $currentType : 'single';
        @endphp
        <select name="type" id="qType" class="form-select @error('type') is-invalid @enderror">
          <option value="single"   @selected($currentType==='single')>Single Choice</option>
          <option value="multiple" @selected($currentType==='multiple')>Multiple Choice</option>
          <option value="short"    @selected($currentType==='short')>Short Answer</option>
        </select>
        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>

      {{-- Points --}}
      <div class="col-md-4 mb-3">
        <label class="form-label">Points</label>
        <input type="number" min="1" step="1" name="points"
               class="form-control @error('points') is-invalid @enderror"
               value="{{ old('points', $question->points ?? $question->marks ?? 1) }}">
        @error('points')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>

      {{-- Scoring --}}
      <div class="col-md-4 mb-3">
        <label class="form-label">Scoring</label>
        @php $sc = old('scoring', $question->scoring ?? 'exact'); @endphp
        <select name="scoring" class="form-select @error('scoring') is-invalid @enderror">
          <option value="exact"    @selected($sc==='exact')>Exact</option>
          <option value="partial"  @selected($sc==='partial')>Partial</option>
          <option value="negative" @selected($sc==='negative')>Negative</option>
        </select>
        @error('scoring')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
    </div>

    {{-- Options (MCQ) --}}
    @php
      $optionsText = '';
      if (!empty($question->options)) {
        $optionsText = implode(PHP_EOL, (array)$question->options);
      }
    @endphp
    <div id="optionsBox" class="mb-3">
      <label class="form-label">Options (one per line)</label>
      <textarea name="options" rows="4"
        class="form-control @error('options') is-invalid @enderror"
        placeholder="Option A&#10;Option B&#10;Option C">{{ old('options', $optionsText) }}</textarea>
      @error('options')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <small class="text-muted">Required for Single/Multiple Choice.</small>
    </div>

    {{-- Correct answer input(s) --}}
    <div class="mb-3" id="answerSingle">
      <label class="form-label">Correct Answer (Single/Short)</label>
      <input name="answer" class="form-control @error('answer') is-invalid @enderror"
             value="{{ old('answer', is_array($question->answer ?? null) ? '' : ($question->answer ?? '')) }}"
             placeholder="For short answer, enter the expected text">
      @error('answer')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3" id="answerMultiple" style="display:none;">
      <label class="form-label">Correct Answers (Multiple) – comma-separated indices, e.g. 1,3</label>
      <input name="answer_multi" class="form-control @error('answer_multi') is-invalid @enderror"
             value="{{ old('answer_multi',
                    is_array($question->answer ?? null) ? implode(',', $question->answer) : '') }}">
      @error('answer_multi')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <small class="text-muted">Tip: Keep the question concise. Use points to weight difficulty.</small>
  </div>

  <div class="card-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit">{{ ($method ?? 'POST')==='POST' ? 'Add Question' : 'Save Changes' }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('questions.index',$quiz) }}">Back</a>
  </div>
</form>

{{-- Minimal toggling JS --}}
@push('scripts')
<script>
(function(){
  const typeSel = document.getElementById('qType');
  const optsBox = document.getElementById('optionsBox');
  const ansSingle = document.getElementById('answerSingle');
  const ansMulti  = document.getElementById('answerMultiple');

  function refresh(){
    const t = typeSel.value;
    if(t === 'short'){
      optsBox.style.display = 'none';
      ansSingle.style.display = '';
      ansMulti.style.display = 'none';
    }else if(t === 'single'){
      optsBox.style.display = '';
      ansSingle.style.display = '';
      ansMulti.style.display = 'none';
    }else{ // multiple
      optsBox.style.display = '';
      ansSingle.style.display = 'none';
      ansMulti.style.display  = '';
    }
  }
  if(typeSel){ typeSel.addEventListener('change', refresh); refresh(); }
})();
</script>
@endpush
