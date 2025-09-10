@extends('layouts.app')
@section('title','Browse Quizzes')

@section('content')
<div class="container py-4">
  <h1 class="mb-3">Browse Quizzes</h1>

  @include('partials._filters_quizzes', ['categories' => $categories ?? []])

  @php $items = $quizzes ?? collect(); @endphp

  @if($items->isEmpty())
    @include('partials._states_cards', ['state'=>'empty'])
  @else
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
      @foreach($items as $quiz)
        <div class="col">
          <div class="card h-100">
            <div class="card-body">
              <h5 class="card-title mb-1">{{ $quiz->title }}</h5>
              <div class="text-muted small mb-2">
                {{ $quiz->category ?? 'General' }} · {{ $quiz->questions_count ?? $quiz->questions()->count() }} questions
              </div>
              <p class="card-text">{{ Str::limit($quiz->description ?? '', 120) }}</p>
            </div>
            <div class="card-footer bg-transparent d-flex gap-2">
              <a href="{{ route('quizzes.show', $quiz) }}" class="btn btn-primary btn-sm">Open</a>
              @auth
                @if(in_array(auth()->user()->role ?? '', ['teacher','admin']))
                  <a href="{{ route('questions.index', $quiz) }}" class="btn btn-outline-secondary btn-sm">Manage Questions</a>
                @endif
              @endauth
            </div>
          </div>
        </div>
      @endforeach
    </div>

    {{-- Simple pagination slot if you pass a LengthAwarePaginator --}}
    @if(method_exists($items, 'links'))
      <div class="mt-3">{{ $items->links() }}</div>
    @endif
  @endif
</div>
@endsection
