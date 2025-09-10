{{-- resources/views/partials/_filters_quizzes.blade.php --}}
<form method="GET" class="row g-2 align-items-end mb-3">
  <div class="col-md-4">
    <label class="form-label">Search</label>
    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Quiz title…">
  </div>
  <div class="col-md-3">
    <label class="form-label">Category</label>
    <select name="cat" class="form-select">
      <option value="">All</option>
      @foreach(($categories ?? []) as $c)
        <option value="{{ $c }}" @selected(request('cat')===$c)>{{ $c }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-md-3">
    <label class="form-label">Status</label>
    <select name="status" class="form-select">
      <option value="">Any</option>
      <option @selected(request('status')==='open') value="open">Open</option>
      <option @selected(request('status')==='closed') value="closed">Closed</option>
    </select>
  </div>
  <div class="col-md-2">
    <button class="btn btn-primary w-100">Filter</button>
  </div>
</form>
