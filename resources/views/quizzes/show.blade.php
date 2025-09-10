@extends('layouts.app')
@section('title',$quiz->title)

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">{{ $quiz->title }}</h1>
    <div class="d-flex gap-2">
      @can('manage', App\Models\Quiz::class)
        <a href="{{ route('quizzes.edit',$quiz) }}" class="btn btn-sm btn-outline-primary">Edit</a>
        <a href="{{ route('questions.index',$quiz) }}" class="btn btn-sm btn-primary">Manage Questions</a>
        <a href="{{ route('quizzes.analytics',$quiz) }}" class="btn btn-sm btn-outline-dark">Analytics</a>
        <a href="{{ route('quizzes.leaderboard',$quiz) }}" class="btn btn-sm btn-outline-success">Leaderboard</a>
        <a href="{{ route('quizzes.export',$quiz) }}" class="btn btn-sm btn-outline-secondary">Export CSV</a>
      @else
        @if($quiz->is_published)
          <a href="{{ route('attempts.start',$quiz) }}" class="btn btn-sm btn-primary">Start Quiz</a>
        @endif
      @endcan
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      @if(isset($quiz->description) && $quiz->description)
        <p class="mb-2">{{ $quiz->description }}</p>
      @endif
      <div class="d-flex flex-wrap gap-3 small">
        <span>Level: <strong>{{ ucfirst($quiz->level ?? '—') }}</strong></span>
        <span>Time limit: <strong>{{ $quiz->time_limit_minutes ?? $quiz->duration_minutes ?? 0 }} min</strong></span>
        <span>Status:
          {!! ($quiz->is_published ?? false)
              ? '<span class="badge bg-success">Published</span>'
              : '<span class="badge bg-secondary">Draft</span>' !!}
        </span>
        <span>Questions: <strong>{{ $quiz->questions_count }}</strong></span>
      </div>
    </div>
  </div>

  @can('manage', App\Models\Quiz::class)
    <h5 class="mb-2">Recent Attempts</h5>
    @if($recentAttempts->count())
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Student</th><th>Score</th><th>Started</th><th>Completed</th><th></th></tr></thead>
          <tbody>
            @foreach($recentAttempts as $a)
              <tr>
                <td>{{ optional($a->student)->name ?? optional($a->user)->name ?? '—' }}</td>
                <td>
                  @if(isset($a->max_score))
                    {{ $a->score }} / {{ $a->max_score }}
                  @else
                    {{ $a->score }}
                  @endif
                </td>
                <td>{{ $a->started_at ?? $a->created_at }}</td>
                <td>{{ $a->completed_at ?? 'In progress' }}</td>
                <td><a href="{{ route('attempts.review',$a) }}" class="btn btn-sm btn-outline-secondary">Review</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="text-muted">No attempts yet.</p>
    @endif
  @endcan
</div>
@endsection
