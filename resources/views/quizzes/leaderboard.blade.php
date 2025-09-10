@extends('layouts.app')
@section('title','Leaderboard · '.$quiz->title)

@section('content')
<div class="container py-4">
  <h1 class="mb-4">Leaderboard — {{ $quiz->title }}</h1>

  @if($attempts->count())
    <table class="table table-striped align-middle">
      <thead>
        <tr>
          <th>Rank</th>
          <th>Student</th>
          <th>Score</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        @foreach($attempts as $i=>$a)
          <tr>
            <td>{{ $i+1 }}</td>
            <td>{{ $a->student->name ?? '—' }}</td>
            <td>{{ (int)$a->score }} / {{ (int)$a->max_score }}</td>
            <td>{{ $a->released_at?->format('Y-m-d H:i') }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @else
    <div class="alert alert-light border">No released results yet.</div>
  @endif
</div>
@endsection
