<form action="{{ $route }}" method="POST" class="card shadow-sm">
    @csrf
    @if(in_array($method, ['PUT', 'PATCH', 'DELETE'])) @method($method) @endif

    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger">Please fix the errors below.</div>
        @endif

        <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                value="{{ old('title', $quiz->title) }}" required>
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" rows="3"
                class="form-control @error('description') is-invalid @enderror">{{ old('description', $quiz->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Level</label>
                @php $levels = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard']; @endphp
                <select name="level" class="form-select">
                    @foreach($levels as $val => $label)
                        <option value="{{ $val }}" @selected(old('level', $quiz->level) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Time Limit (minutes)</label>
                <input type="number" min="0" name="time_limit_minutes" class="form-control"
                    value="{{ old('time_limit_minutes', $quiz->time_limit_minutes ?? $quiz->duration_minutes) }}">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Status</label>
                <select name="is_published" class="form-select">
                    <option value="0" @selected(old('is_published', $quiz->is_published) == 0)>Draft</option>
                    <option value="1" @selected(old('is_published', $quiz->is_published) == 1)>Published</option>
                </select>
            </div>
        </div>
    </div>

    <div class="card-footer d-flex gap-2">
        <button class="btn btn-primary" type="submit">{{ $submitLabel }}</button>
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>