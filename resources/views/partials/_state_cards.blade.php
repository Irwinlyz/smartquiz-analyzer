{{-- resources/views/partials/_states_cards.blade.php --}}
@php
  $state = $state ?? 'empty';  // 'empty' | 'error' | 'loading'
  $message = $message ?? null;
@endphp

@if($state === 'loading')
  <div class="card text-center p-4"><div class="spinner-border me-2" role="status"></div> Loading…</div>
@elseif($state === 'error')
  <div class="card border-danger p-4 text-danger">
    <h5 class="mb-1">Something went wrong</h5>
    <div>{{ $message ?? 'Please try again later.' }}</div>
  </div>
@else
  <div class="card p-4 text-center text-muted">No items to display.</div>
@endif
