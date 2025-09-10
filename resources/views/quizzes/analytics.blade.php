@extends('layouts.app')
@section('title','Analytics · '.$quiz->title)

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Analytics · {{ $quiz->title }}</h1>
    <a class="btn btn-outline-secondary" href="{{ route('quizzes.show',$quiz) }}">Back</a>
  </div>

  <div class="row g-3">
    <div class="col-md-3">
      <div class="card"><div class="card-body text-center">
        <div class="small text-muted">Attempts</div>
        <div class="display-6">{{ $stats['attempts'] ?? 0 }}</div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card"><div class="card-body text-center">
        <div class="small text-muted">Average</div>
        <div class="display-6">{{ number_format($stats['avg'] ?? 0,2) }}</div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card"><div class="card-body text-center">
        <div class="small text-muted">Max</div>
        <div class="display-6">{{ $stats['max'] ?? 0 }}</div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card"><div class="card-body text-center">
        <div class="small text-muted">Min</div>
        <div class="display-6">{{ $stats['min'] ?? 0 }}</div>
      </div></div>
    </div>
  </div>
</div>
@endsection
