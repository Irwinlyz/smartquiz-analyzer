@extends('layouts.app')
@section('title','Manage Quizzes')

@section('content')
<div class="container py-4">
  <h1 class="mb-4">Manage Quizzes</h1>

  @if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif

  <form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
      <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search...">
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select">
        <option value="">All</option>
        <option value="published" @selected(request('status')==='published')>Published</option>
        <option value="draft" @selected(request('status')==='draft')>Draft</option>
      </select>
    </div>
    <div class="col-md-3 d-grid">
      <button class="btn btn-outline-secondary">Filter</button>
    </div>
    <div class="col-md-2 d-grid">
      <a href="{{ route('quizzes.create') }}" class="btn btn-primary">New Quiz</a>
    </div>
  </form>

  @if($quizzes->count())
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Title</th>
            <th>Questions</th>
            <th>Status</th>
            <th>Updated</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($quizzes as $quiz)
            <tr>
              <td><a href="{{ route('quizzes.show',$quiz) }}">{{ $quiz->title }}</a></td>
              <td>{{ $quiz->questions_count }}</td>
              <td>{!! $quiz->is_published ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-secondary">Draft</span>' !!}</td>
              <td>{{ $quiz->updated_at->diffForHumans() }}</td>
              <td class="text-end">
                <a href="{{ route('quizzes.show',$quiz) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                <a href="{{ route('quizzes.edit',$quiz) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form action="{{ route('quizzes.destroy',$quiz) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this quiz?');">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="mt-3">{{ $quizzes->withQueryString()->links() }}</div>
  @else
    <div class="alert alert-light border">No quizzes found.</div>
  @endif
</div>
@endsection
