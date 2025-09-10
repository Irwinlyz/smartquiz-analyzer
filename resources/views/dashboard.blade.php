@extends('layouts.app')
@section('title','Dashboard')

@section('content')
<div class="container py-4">
  

  {{-- Flash messages --}}
  @if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif

  {{-- ADMIN SECTION --}}
  @if(Auth::user() && Auth::user()->role === 'admin')
  <h1 class="mb-4">Admin Dashboard</h1>
    <div class="mb-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Admin Tools</h5>
          <a href="{{ route('audit.logs.index') }}" class="btn btn-sm btn-outline-dark rounded-pill">View Audit Logs</a>
        </div>
      </div>
    </div>
  @endif

  {{-- TEACHER SECTION --}}
  @can('manage', App\Models\Quiz::class)
  <h1 class="mb-4">Teacher Dashboard</h1>
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title d-flex justify-content-between align-items-center">
              Manage Quizzes
              <a href="{{ route('quizzes.create') }}" class="btn btn-sm btn-primary rounded-pill">New Quiz</a>
            </h5>

            @if($recentQuizzes->count())
              <div class="list-group">
                @foreach($recentQuizzes as $quiz)
                  <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                      <strong>{{ $quiz->title }}</strong>
                      <div class="small text-muted">
                        {{ $quiz->is_published ? 'Published' : 'Draft' }} ·
                        {{ $quiz->questions_count }} questions
                      </div>
                    </div>
                    <div class="d-flex gap-2">
                      <a href="{{ route('quizzes.show',$quiz) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                      <a href="{{ route('quizzes.edit',$quiz) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <p class="text-muted mb-0">No quizzes yet. Click <em>New Quiz</em> to create one.</p>
            @endif
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title">Quick Links</h5>
            <div class="list-group">
              <a href="{{ route('quizzes.index') }}" class="list-group-item list-group-item-action">All Quizzes</a>
              <a href="{{ route('attempts.history') }}" class="list-group-item list-group-item-action">Recent Attempts</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endcan

  {{-- STUDENT SECTION --}}
  @cannot('manage', App\Models\Quiz::class)
  <h1 class="mb-4">Student Dashboard</h1>
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title d-flex justify-content-between align-items-center">
              Available Quizzes
              <a href="{{ route('quizzes.browse') }}" class="btn btn-sm btn-outline-secondary rounded-pill">Browse All</a>
            </h5>

            @if($availableQuizzes->count())
              <div class="list-group">
                @foreach($availableQuizzes as $quiz)
                  <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                      <strong>{{ $quiz->title }}</strong>
                      <div class="small text-muted">{{ $quiz->description }}</div>
                    </div>
                    <a href="{{ route('attempts.start',$quiz) }}" class="btn btn-sm btn-primary rounded-pill">Start</a>
                  </div>
                @endforeach
              </div>
            @else
              <p class="text-muted mb-0">No published quizzes right now. Check back later!</p>
            @endif
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title">Your Activity</h5>
            <a href="{{ route('attempts.history') }}" class="btn w-100 btn-outline-primary rounded-pill">View Attempt History</a>
          </div>
        </div>
      </div>
    </div>
  @endcannot
</div>
@endsection
