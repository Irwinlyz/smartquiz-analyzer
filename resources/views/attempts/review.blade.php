@extends('layouts.app')
@section('title','Review Attempt')

@section('content')
<div class="container py-4">
  <h1 class="mb-3">Attempt Review</h1>

  @isset($attempt)
    <div class="card mb-3">
      <div class="card-body">
        <div><strong>Quiz:</strong> {{ $attempt->quiz->title ?? '—' }}</div>
        <div><strong>Status:</strong> {{ ucfirst(str_replace('_',' ',$attempt->status)) }}</div>
        <div><strong>Auto score:</strong> {{ number_format($attempt->auto_score,2) }}</div>
        <div><strong>Manual score:</strong> {{ number_format($attempt->manual_score,2) }}</div>
        <div><strong>Max:</strong> {{ number_format($attempt->max_score,2) }}</div>
      </div>
    </div>

    @if(auth()->check() && in_array(auth()->user()->role ?? '', ['teacher','admin']))
      <a class="btn btn-primary" href="{{ route('attempts.mark',$attempt) }}">Go to Marking</a>
    @endif
    <a class="btn btn-outline-secondary" href="{{ route('attempts.show',$attempt) }}">View Result</a>
  @else
    <div class="alert alert-info">No attempt data was provided.</div>
  @endisset
</div>
@endsection
