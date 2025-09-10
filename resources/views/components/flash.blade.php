{{-- resources/views/components/flash.blade.php --}}
@if(session('status'))
  <div class="container mt-3">
    <div class="alert alert-success">{{ session('status') }}</div>
  </div>
@endif
@if(session('error'))
  <div class="container mt-3">
    <div class="alert alert-danger">{{ session('error') }}</div>
  </div>
@endif
@if ($errors->any())
  <div class="container mt-3">
    <div class="alert alert-danger">Please fix the errors below.</div>
  </div>
@endif
