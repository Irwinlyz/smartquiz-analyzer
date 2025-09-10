@extends('layouts.app')
@section('title','Create Quiz')

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Create Quiz</h1>
    <a href="{{ route('quizzes.index') }}" class="btn btn-outline-secondary">Back</a>
  </div>

  @include('quizzes._form', [
    'quiz'  => new \App\Models\Quiz,
    'route' => route('quizzes.store'),
    'method'=> 'POST',
    'submitLabel' => 'Create Quiz'
  ])
</div>
@endsection
