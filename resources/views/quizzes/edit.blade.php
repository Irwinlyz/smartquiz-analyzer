@extends('layouts.app')
@section('title','Edit Quiz')

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Edit Quiz</h1>
    <div class="d-flex gap-2">
      <a href="{{ route('quizzes.show',$quiz) }}" class="btn btn-outline-secondary">Open</a>
      <a href="{{ route('quizzes.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
  </div>

  @include('quizzes._form', [
    'quiz'  => $quiz,
    'route' => route('quizzes.update', $quiz),
    'method'=> 'PUT',
    'submitLabel' => 'Save Changes'
  ])
</div>
@endsection
