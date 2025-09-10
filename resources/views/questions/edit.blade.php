@extends('layouts.app')
@section('title','Edit Question')

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Edit Question · {{ $quiz->title }}</h1>
    <a class="btn btn-outline-secondary" href="{{ route('questions.index',$quiz) }}">Back</a>
  </div>

  @include('questions._form', [
    'route'    => route('questions.update', [$quiz,$question]),
    'method'   => 'PUT',
    'question' => $question
  ])
</div>
@endsection
