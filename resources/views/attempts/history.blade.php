@extends('layouts.app')
@section('title','Attempt History')

@section('content')
<div class="container py-4">
  <h1 class="mb-3">Your Attempt History</h1>

  @if($attempts->isEmpty())
    <div class="card p-4 text-center text-muted">You haven’t submitted any attempts yet.</div>
  @else
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Date</th>
            <th>Quiz</th>
            <th class="text-end">Score</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        @foreach($attempts as $a)
          <tr>
            <td class="text-nowrap">
              {{ optional($a->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i') }}
            </td>
            <td>{{ $a->quiz->title ?? '—' }}</td>
            <td class="text-end">
              {{ number_format($a->score,2) }} / {{ number_format($a->max_score,2) }}
            </td>
            <td>
              @php
                $color = $a->status === 'graded' ? 'success' : ($a->status === 'pending_review' ? 'warning' : 'secondary');
              @endphp
              <span class="badge bg-{{ $color }}">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span>
            </td>
            <td class="text-end">
              <a class="btn btn-sm btn-primary" href="{{ route('attempts.show', $a) }}">View</a>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>

    <div class="mt-3">{{ $attempts->links() }}</div>
  @endif

  <div class="mt-3">
    <a class="btn btn-outline-secondary" href="{{ route('home') }}">Back to Dashboard</a>
  </div>
</div>
@endsection
