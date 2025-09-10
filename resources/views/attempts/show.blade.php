@extends('layouts.app')
@section('title','Result')

@section('content')
<div class="container py-5">
  <h1 class="text-center mb-4">
    @if($attempt->status === 'graded' && $attempt->released_at)
      Congratulations
    @elseif($attempt->status === 'pending_review')
      Submission received
    @else
      Grading complete
    @endif
  </h1>

  <div class="card mx-auto" style="max-width:820px;">
    <div class="card-body text-center">
      <div class="mb-2 text-muted">Category : {{ $attempt->quiz->title }}</div>

      @if($attempt->status === 'pending_review')
        <h3 class="mb-3">Provisional score</h3>
        <div class="display-5 fw-bold mb-1">
          {{ number_format($attempt->auto_score, 2) }} / {{ number_format($attempt->max_score, 2) }}
        </div>
        <div class="text-muted mb-4">
          MCQ/True-False questions are auto-scored. Short answers will be graded by your teacher.
        </div>

      @elseif($attempt->status === 'graded' && $attempt->released_at)
        <h3 class="mb-3">Final score</h3>

        {{-- Totals block with optional penalty --}}
        <div class="d-inline-block text-start mb-3">
          <div>Auto score: <strong>{{ number_format($attempt->auto_score, 2) }}</strong></div>
          <div>Manual score: <strong>{{ number_format($attempt->manual_score, 2) }}</strong></div>
          @if(!is_null($attempt->penalty_score ?? null))
            <div>Penalty (negative marking): <strong>-{{ number_format($attempt->penalty_score, 2) }}</strong></div>
          @endif
        </div>

        <div class="display-5 fw-bold mb-1">
          {{ number_format($attempt->score, 2) }} / {{ number_format($attempt->max_score, 2) }}
          @if(method_exists($attempt, 'getPercentAttribute') && !is_null($attempt->percent))
            <div class="fs-5 text-muted">{{ number_format($attempt->percent, 2) }}%</div>
          @endif
        </div>

        <div class="text-muted mb-4">
          Released on {{ optional($attempt->released_at)->format('Y-m-d H:i') }}
        </div>

      @else
        <h3 class="mb-3">Grading complete</h3>
        <div class="text-muted mb-4">
          Your teacher hasn’t released the results yet.
        </div>
      @endif

      <div class="d-flex justify-content-center gap-2">
        <a href="{{ route('home') }}" class="btn btn-outline-secondary">Back to Home</a>
        <a href="{{ route('quizzes.show', $attempt->quiz) }}" class="btn btn-primary">Play Again</a>
      </div>

      {{-- Optional status badge --}}
      <div class="mt-3">
        <span class="badge bg-{{ $attempt->status === 'graded' ? 'success' : ($attempt->status === 'pending_review' ? 'warning' : 'secondary') }}">
          {{ ucfirst(str_replace('_',' ', $attempt->status)) }}
        </span>
      </div>
    </div>
  </div>
</div>
@endsection
