<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AttemptGrader;

class AttemptController extends Controller
{
    // Show the player (your quizzes/start.blade.php drives the UI)
    public function create(Quiz $quiz)
    {
        $quiz->load(['questions' => fn($q) => $q->inRandomOrder()]);
        return view('attempts.create', compact('quiz'));
    }


public function store(Request $request, Quiz $quiz, AttemptGrader $grader)
{
    $data = $request->validate([
        'answers'           => 'required|array',
        // allow string or array per question; we’ll normalize in code
        'answers.*'         => 'nullable',
    ]);

    $attempt = null;

    DB::transaction(function () use ($quiz, $data, $grader, &$attempt) {
        $quiz->load('questions');

        $attempt = QuizAttempt::create([
            'quiz_id'      => $quiz->id,
            'student_id'   => auth()->id(),
            'started_at'   => now(),
            'completed_at' => now(),
            'status'       => 'submitted',
        ]);

        $auto = 0.0; $manual = 0.0; $max = 0.0; $needsReview = false;
        $penaltyTotal = 0.0; // <— we’ll actually use it now

        foreach ($quiz->questions as $q) {
            $qid   = $q->id;
            $stud  = $data['answers'][$qid] ?? null;
            $marks = (float) ($q->marks ?? $q->points ?? 1.0);
            $max  += $marks;

            $isShort = ($q->type === 'short');

            // Delegate grading to Strategy
            $awarded = $grader->score($q, $stud);
            $awarded = max(0.0, min($marks, (float) $awarded)); // clamp

            // Attempt-level penalty for negative marking items when wrong
            if (($q->scoring ?? null) === 'negative' && $awarded <= 0.0) {
                $penalty = (float) ($q->penalty ?? 0.25 * $marks);
                $penaltyTotal += max(0.0, $penalty);
            }

            // Manual review for short answers unless auto-awarded > 0
            $needs = $isShort && ($awarded <= 0.0);

            $attempt->answers()->create([
                'question_id'    => $qid,
                'student_answer' => is_array($stud) ? json_encode(array_values($stud)) : (string) $stud,
                'is_correct'     => $awarded >= $marks,     // note: partial credit => false (expected)
                'needs_grading'  => $needs,
                'awarded'        => $needs ? 0.0 : $awarded,
            ]);

            if ($needs) { $needsReview = true; } else { $auto += $awarded; }
        }

        // Totals
        $attempt->auto_score   = $auto;
        $attempt->manual_score = $manual;
        $attempt->max_score    = $max;

        // Apply attempt-level penalty here (Option 1)
        $rawTotal = ($attempt->auto_score + $attempt->manual_score) - $penaltyTotal;
        $attempt->score = max(0.0, $rawTotal);

        $attempt->status      = $needsReview ? 'pending_review' : 'graded';
        $attempt->released_at = $needsReview ? null : now();

        // Optional: persist penalty if you add a column; otherwise omit
        $attempt->penalty_score = $penaltyTotal;

        $attempt->save();
    });

    return redirect()->route('attempts.show', $attempt);
}

    // GET /attempts/{attempt}/review
    public function review(QuizAttempt $attempt)
    {
        $user = request()->user();

        // Teachers/Admins: if the attempt still needs grading, go to the mark page
        if ($user && in_array($user->role, ['teacher', 'admin'], true)) {
            if ($attempt->status !== 'graded') {
                return redirect()->route('attempts.mark', $attempt);
            }
        }

        // Students (or graded attempts): show the read-only result page
        return redirect()->route('attempts.show', $attempt);
    }
    // Result page
    public function show(QuizAttempt $attempt)
    {
        $attempt->loadMissing('quiz');
        $max = data_get($attempt->detail, 'max_score', null);
        return view('attempts.show', compact('attempt', 'max'));
    }

    public function history()
    {
        $userId = auth()->id();

        $attempts = QuizAttempt::query()
            ->with('quiz')
            ->where('student_id', $userId)
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('attempts.history', compact('attempts'));
    }

    public function normalizeAnswerValue($v)
    {
        // cast everything to trimmed lowercase strings for comparisons
        return is_string($v) ? mb_strtolower(trim($v)) : $v;
    }

    public function pointsForQuestion(\App\Models\Question $q): float
    {
        // fall back nicely
        return (float) ($q->marks ?? $q->points ?? 1);
    }

    // GET: /attempts/{attempt}/mark   (teacher)
    public function mark(QuizAttempt $attempt)
    {
        // $this->authorize('teacher'); // or your EnsureTeacher middleware on the route

        $attempt->load(['quiz.questions', 'answers']);
        // Filter short-answer questions with their student answers
        $rows = $attempt->answers->map(function ($ans) use ($attempt) {
            $q = $attempt->quiz->questions->firstWhere('id', $ans->question_id);
            return (object) [
                'answer' => $ans,
                'question' => $q,
                'student' => $ans->student_answer,
                'marks' => (float) ($q->marks ?? 1),
            ];
        })->filter(fn($r) => optional($r->question)->type === 'short');

        return view('attempts.mark', [
            'attempt' => $attempt,
            'rows' => $rows,
        ]);
    }

    // PATCH: /attempts/{attempt}/grade  (teacher) – grant full marks (or from form)
    public function manualGrade(Request $request, QuizAttempt $attempt)
    {
        // middleware ['auth','teacher'] already on route group
        $data = $request->validate([
            'scores' => 'sometimes|array',     // scores[answer_id] => awarded
            'scores.*' => 'numeric|min:0',
            'publish' => 'sometimes|boolean',   // if ticked, release results
        ]);

        $attempt->load(['quiz.questions', 'answers']);

        $manual = 0.0;

        foreach ($attempt->answers as $ans) {
            if (!$ans->needs_grading)
                continue;
            if (!isset($data['scores'][$ans->id]))
                continue;

            $q = $attempt->quiz->questions->firstWhere('id', $ans->question_id);
            $max = (float) ($q->marks ?? 1);
            $aw = max(0.0, min($max, (float) $data['scores'][$ans->id]));

            $ans->awarded = $aw;
            $ans->is_correct = ($aw >= $max);
            $ans->needs_grading = false;
            $ans->save();

            $manual += $aw;
        }

        $attempt->manual_score = $manual;                            // sum for all short answers
        $attempt->score = $attempt->auto_score + $attempt->manual_score;
        $attempt->status = 'graded';

        if ($request->boolean('publish')) {
            $attempt->released_at = now();
        }

        $attempt->graded_at = now();
        $attempt->save();

        if ($request->has('publish')) {
            return redirect()->route('quizzes.show', $attempt->quiz_id)
                ->with('status', 'Grades published.');
        }

        return back()->with('status', 'Grades saved (not published).');
    }


}
