@extends('layouts.app')
@section('title','Forbidden')

@section('content')
<div class="container py-5">
  <div class="alert alert-danger">
    <h4 class="alert-heading">Access denied</h4>
    <p>You don’t have permission to access this page.</p>
    @auth
      <p class="mb-0 small text-muted">
        User: {{ auth()->user()->email }} · Role: {{ auth()->user()->role ?? 'n/a' }}
      </p>
    @endauth
  </div>
  <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
</div>
@endsection