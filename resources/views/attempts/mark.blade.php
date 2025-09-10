@extends('layouts.app')
@section('title', 'Manual Marking · ' . $attempt->quiz->title)

@section('content')
    <div class="container py-4">
        <h1 class="mb-3">Manual Marking — {{ $attempt->quiz->title }}</h1>

        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if($rows->isEmpty())
            <div class="alert alert-light border">No short-answer responses to mark.</div>
        @else
            <form method="POST" action="{{ route('attempts.manual_grade', $attempt) }}" class="card">
                @csrf @method('PATCH')
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Short Answers</h5>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="give_full" value="1" id="give_full">
                            <label class="form-check-label" for="give_full">Give full marks to all</label>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Question</th>
                                    <th>Student Answer</th>
                                    <th>Marks</th>
                                    <th>Awarded</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $i => $row)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $row->question->data['prompt'] ?? $row->question->text }}</td>
                                        <td><code>{{ $row->student }}</code></td>
                                        <td>{{ $row->marks }}</td>
                                        <td style="max-width:120px">
                                            <input type="number" step="0.01" min="0" max="{{ $row->marks }}"
                                                class="form-control form-control-sm" name="scores[{{ $row->answer->id }}]"
                                                value="{{ (float) ($row->answer->awarded ?? 0) }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        Provisional (auto): <strong>{{ (int) $attempt->auto_score }}</strong> ·
                        Manual so far: <strong>{{ (int) $attempt->manual_score }}</strong> ·
                        Max: <strong>{{ (int) $attempt->max_score }}</strong>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary" name="publish" value="0">Save (draft)</button>
                        <button class="btn btn-primary" name="publish" value="1">Save & Publish</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection