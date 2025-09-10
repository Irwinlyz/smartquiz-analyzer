@extends('layouts.app')
@section('title','Questions · '.$quiz->title)

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Questions · {{ $quiz->title }}</h1>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="{{ route('quizzes.show',$quiz) }}">Back to Quiz</a>
      <a class="btn btn-primary" href="{{ route('questions.create',$quiz) }}">Add Question</a>
    </div>
  </div>

  @if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif

  @if($questions->count())
    <div class="list-group">
      @foreach($questions as $q)
        <div class="list-group-item">
          <div class="d-flex justify-content-between align-items-start">
            <div class="me-3">
              <div><strong>Q{{ $loop->iteration }}.</strong> {!! nl2br(e($q->text)) !!}</div>
              <div class="small text-muted mt-1">
                Type: {{ strtoupper($q->type) }} · Points: {{ $q->points ?? $q->marks ?? 1 }} · Scoring: {{ ucfirst($q->scoring ?? 'exact') }}
              </div>
              @if(!empty($q->options))
                <ul class="small mt-2 mb-0">
                  @foreach((array) $q->options as $opt)
                    <li>{{ $opt }}</li>
                  @endforeach
                </ul>
              @endif
            </div>
            <div class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-primary" href="{{ route('questions.edit',[$quiz,$q]) }}">Edit</a>
              <form action="{{ route('questions.destroy',[$quiz,$q]) }}" method="POST" onsubmit="return confirm('Delete this question?');">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @else
    <div class="alert alert-light border">No questions yet. Click “Add Question”.</div>
  @endif
</div>
@endsection
