@if(session('status'))
  <div class="alert alert-success">{{ session('status') }}</div>
@endif

@extends('layouts.app')
@section('title','Your Profile')

@section('content')
<div class="container py-4">
  <h1 class="mb-3">Profile</h1>
  <div class="card"><div class="card-body">
    <div><strong>Name:</strong> {{ $user->name }}</div>
    <div><strong>Email:</strong> {{ $user->email }}</div>
    <div><strong>Role:</strong> {{ $user->role ?? 'n/a' }}</div>
  </div></div>
</div>
@endsection
