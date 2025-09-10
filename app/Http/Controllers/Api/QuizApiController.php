<?php
//Author: Chong Pei Lee
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\AttemptAnswer;
use Illuminate\Support\Facades\DB;

class QuizApiController extends Controller
{
    /**
     * GET /api/v1/quizzes
     * Filters: ?teacher_id=&active=1&per_page=20
     */
    public function index(Request $request)
    {
        $q = Quiz::query()->select(
            'id','title','starts_at','ends_at','duration_minutes','teacher_id','is_active'
        );

        if ($request->filled('teacher_id')) {
            $q->where('teacher_id', (int) $request->input('teacher_id'));
        }

        if ($request->boolean('active')) {
            $now = now();
            $q->where('is_active', true)
              ->where(fn($w) => $w->whereNull('starts_at')->orWhere('starts_at','<=',$now))
              ->where(fn($w) => $w->whereNull('ends_at')->orWhere('ends_at','>=',$now));
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 20)));
        return response()->json($q->latest()->paginate($perPage));
    }

    /**
     * GET /api/v1/quizzes/{quiz}
     */
    public function show(Quiz $quiz)
    {
        $quiz->setVisible([
            'id','title','starts_at','ends_at','duration_minutes','teacher_id','is_active'
        ]);
        $quiz->load(['questions:id,quiz_id,type,scoring,marks,data']);

        return response()->json($quiz);
    }

    /**
     * POST /api/v1/quizzes
     * Require Sanctum token with teacher OR admin
     * teacher_id is taken from authenticated user (not from client)
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (! $user || (! $user->tokenCan('teacher') && ! $user->tokenCan('admin'))) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'title'            => ['required','string','max:255'],
            'is_active'        => ['sometimes','boolean'],
            'starts_at'        => ['nullable','date'],
            'ends_at'          => ['nullable','date','after_or_equal:starts_at'],
            'duration_minutes' => ['required','integer','min:1','max:1000'],
        ]);

        $quiz = Quiz::create($validated + [
            'teacher_id' => $user->id,
        ]);

        return response()->json([
            'data' => $quiz->only('id','title','teacher_id','starts_at','ends_at','duration_minutes','is_active')
        ], 201);
    }

    /**
     * PATCH /api/v1/quizzes/{quiz}
     * Teachers can update ONLY their own quizzes; admin can update all.
     * Optional teacher_id change allowed only for admin.
     */
    public function update(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        if (! $user || (! $user->tokenCan('teacher') && ! $user->tokenCan('admin'))) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (! $user->tokenCan('admin') && $quiz->teacher_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'title'            => ['sometimes','string','max:255'],
            'is_active'        => ['sometimes','boolean'],
            'starts_at'        => ['sometimes','nullable','date'],
            'ends_at'          => ['sometimes','nullable','date','after_or_equal:starts_at'],
            'duration_minutes' => ['sometimes','integer','min:1','max:1000'],
        ]);

        if ($user->tokenCan('admin') && $request->filled('teacher_id')) {
            $request->validate(['teacher_id' => ['exists:users,id']]);
            $data['teacher_id'] = (int) $request->input('teacher_id');
        }

        $quiz->update($data);

        return response()->json(
            $quiz->only('id','title','teacher_id','starts_at','ends_at','duration_minutes','is_active')
        );
    }

    /**
     * DELETE /api/v1/quizzes/{quiz}
     */
    public function destroy(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        if (! $user || (! $user->tokenCan('teacher') && ! $user->tokenCan('admin'))) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (! $user->tokenCan('admin') && $quiz->teacher_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $quiz->delete();
        return response()->json(['deleted' => true]);
    }

        public function leaderboard(Request $request, Quiz $quiz)
    {
        // optional: limit & whether to require graded attempts only
        $limit = (int) ($request->integer('limit') ?: 10);
        $requireGraded = filter_var($request->query('graded', '0'), FILTER_VALIDATE_BOOLEAN);

        // If your schema stores score as decimal, ensure it's not null
        // Only include finished attempts; optionally require graded_at
        $base = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('completed_at');

        if ($requireGraded) {
            $base->whereNotNull('graded_at');
        }

        // Build durations (seconds) if you have started_at/completed_at
        // Use DB::raw safely; MySQL TIMESTAMPDIFF returns seconds
        $sub = $base
            ->select([
                'student_id',
                DB::raw('MAX(score)           AS best_score'),
                DB::raw('COUNT(*)             AS attempts_count'),
                DB::raw('MIN(completed_at)    AS first_completed_at'),
                DB::raw('MAX(completed_at)    AS last_completed_at'),
                // find the minimal duration among attempts (fastest)
                DB::raw('MIN(TIMESTAMPDIFF(SECOND, started_at, completed_at)) AS best_duration_sec')
            ])
            ->groupBy('student_id');

        // Join users for name/email
        $rows = DB::table(DB::raw("({$sub->toSql()}) as s"))
            ->mergeBindings($sub->getQuery())
            ->join('users as u', 'u.id', '=', 's.student_id')
            ->orderByDesc('s.best_score')
            ->orderBy('s.best_duration_sec')       // shorter is better
            ->orderBy('s.first_completed_at')      // earlier is better
            ->limit($limit)
            ->get([
                'u.id as student_id',
                'u.name as student_name',
                'u.email as student_email',
                's.best_score',
                's.attempts_count',
                's.best_duration_sec',
                's.first_completed_at',
                's.last_completed_at',
            ]);

        // Compute rank & sanitize nulls
        $leaderboard = [];
        $rank = 1;
        foreach ($rows as $r) {
            $leaderboard[] = [
                'rank'              => $rank++,
                'student_id'        => (int) $r->student_id,
                'student_name'      => $r->student_name,
                'student_email'     => $r->student_email,
                'best_score'        => (float) $r->best_score,
                'attempts_count'    => (int) $r->attempts_count,
                'best_duration_sec' => is_null($r->best_duration_sec) ? null : (int) $r->best_duration_sec,
                'first_completed_at'=> $r->first_completed_at,
                'last_completed_at' => $r->last_completed_at,
            ];
        }

        return response()->json([
            'success'     => true,
            'quiz_id'     => $quiz->id,
            'leaderboard' => $leaderboard,
            'count'       => count($leaderboard),
        ], 200);
    }

        public function analytics(Request $request, Quiz $quiz)
    {
        // Only completed attempts are considered for KPIs
        $attempts = QuizAttempt::with(['attemptAnswers'])
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('completed_at')
            ->get();

        $attemptCount = $attempts->count();

        // Aggregate attempt-level stats
        $scores = $attempts->pluck('score')->filter(fn($s) => $s !== null)->values();
        $avgScore = $scores->count() ? round($scores->avg(), 2) : 0.0;
        $minScore = $scores->count() ? (float) $scores->min() : 0.0;
        $maxScore = $scores->count() ? (float) $scores->max() : 0.0;

        // Average duration in seconds (compute in PHP to avoid DB func issues)
        $durations = $attempts->map(function ($a) {
            if (!$a->started_at || !$a->completed_at) return null;
            return $a->started_at->diffInSeconds($a->completed_at);
        })->filter()->values();
        $avgDurationSec = $durations->count() ? (int) round($durations->avg()) : null;

        // Question/item stats (difficulty p = avg_awarded/marks)
        $quiz->load(['questions.answers']);
        $questionStats = [];

        foreach ($quiz->questions as $q) {
            $qid = $q->id;
            $marksMax = (float) ($q->marks ?? 1.0);

            // pull all AttemptAnswer rows for this question across the attempts
            // - for MCQ/TF you stored awarded_marks on one of the rows (first row in your finish());
            // - for SHORT(MANUAL) you store a single row with awarded_marks when marked.
            $rows = AttemptAnswer::whereIn('attempt_id', $attempts->pluck('id'))
                ->where('question_id', $qid)
                ->get();

            // awarded marks: take the max per attempt_id (covers MCQ/TF multi-rows)
            $byAttempt = $rows->groupBy('attempt_id');
            $awardedPerAttempt = $byAttempt->map(function ($r) {
                // some rows may have null awarded_marks (pending); treat as 0
                return (float) ($r->pluck('awarded_marks')->filter()->max() ?? 0.0);
            });

            $answeredAttempts = $awardedPerAttempt->count(); // attempts that have any row for this Q
            $sumAwarded = (float) $awardedPerAttempt->sum();
            $avgAwarded = $answeredAttempts ? round($sumAwarded / $answeredAttempts, 2) : 0.0;

            // difficulty p-value: average proportion of marks obtained
            $pValue = $marksMax > 0 ? round($avgAwarded / $marksMax, 3) : null;

            // correct count: rows with is_correct=1 (any row true counts as correct for the attempt)
            $correctPerAttempt = $byAttempt->map(function ($r) {
                return $r->contains(fn($x) => (int)($x->is_correct ?? 0) === 1);
            });
            $correctCount = $correctPerAttempt->filter()->count();

            // discrimination (simple): difference in p between top/bottom 27% by total score
            $discrimination = null;
            if ($attemptCount >= 8) { // need enough data
                $sorted = $attempts->sortByDesc('score')->values();
                $k = max(1, (int) floor($attemptCount * 0.27));
                $topIds = $sorted->take($k)->pluck('id')->all();
                $botIds = $sorted->slice(-$k)->pluck('id')->all();

                $topAwarded = $awardedPerAttempt->only($topIds);
                $botAwarded = $awardedPerAttempt->only($botIds);

                $topP = ($marksMax > 0 && $topAwarded->count())
                    ? ($topAwarded->avg() / $marksMax) : 0.0;
                $botP = ($marksMax > 0 && $botAwarded->count())
                    ? ($botAwarded->avg() / $marksMax) : 0.0;

                $discrimination = round($topP - $botP, 3);
            }

            $questionStats[] = [
                'question_id'       => $qid,
                'type'              => $q->type,
                'scoring'           => $q->scoring,
                'marks'             => $marksMax,
                'attempted_count'   => $answeredAttempts,
                'correct_count'     => $correctCount,
                'avg_awarded'       => $avgAwarded,
                'difficulty_p'      => $pValue,       // 0..1 (higher = easier)
                'discrimination'    => $discrimination, // -1..+1 (higher = better)
            ];
        }

        // Sort items by difficulty (hardest first)
        usort($questionStats, fn($a,$b) => ($a['difficulty_p'] <=> $b['difficulty_p']));

        return response()->json([
            'success'          => true,
            'quiz'             => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'duration_minutes' => $quiz->duration_minutes,
            ],
            'attempts'         => [
                'count'           => $attemptCount,
                'avg_score'       => $avgScore,
                'min_score'       => $minScore,
                'max_score'       => $maxScore,
                'avg_duration_sec'=> $avgDurationSec,
            ],
            'items'            => $questionStats,
        ], 200);
    }

    public function exportResults(Request $request, Quiz $quiz)
    {
        // --- AuthZ: teacher only (adjust if you use policies) ---
        $user = $request->user();
        $isTeacher = ($user->role ?? null) === 'teacher' || $user->tokenCan('teacher');
        if (!$isTeacher) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $format = strtolower((string) $request->query('format', 'csv'));
        if ($format !== 'csv') {
            return response()->json(['message' => 'Unsupported format'], 400);
        }

        // Optional filters
        $from = $request->query('from'); // e.g. 2025-09-01
        $to   = $request->query('to');   // e.g. 2025-09-30

        // Base query: only completed attempts
        $q = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('completed_at');

        if ($from) $q->whereDate('completed_at', '>=', $from);
        if ($to)   $q->whereDate('completed_at', '<=', $to);

        // We’ll join users to avoid N+1. Adjust table/columns if different.
        $q->leftJoin('users', 'users.id', '=', 'quiz_attempts.student_id')
          ->orderBy('quiz_attempts.completed_at', 'asc')
          ->select([
              'quiz_attempts.id as attempt_id',
              'quiz_attempts.quiz_id',
              'quiz_attempts.student_id',
              'users.name as student_name',
              'users.email as student_email',
              'quiz_attempts.score',
              'quiz_attempts.started_at',
              'quiz_attempts.completed_at',
              'quiz_attempts.graded_at',
          ]);

        // Streamed CSV response
        $filename = sprintf('quiz-%d-results.csv', $quiz->id);

        return new StreamedResponse(function () use ($q) {
            $out = fopen('php://output', 'w');

            // CSV header
            fputcsv($out, [
                'attempt_id',
                'student_id',
                'student_name',
                'student_email',
                'score',
                'duration_sec',
                'started_at',
                'completed_at',
                'graded_at',
            ]);

            // Chunk through rows
            $q->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    // Duration (null-safe)
                    $started   = $r->started_at ? \Illuminate\Support\Carbon::parse($r->started_at) : null;
                    $completed = $r->completed_at ? \Illuminate\Support\Carbon::parse($r->completed_at) : null;
                    $duration  = ($started && $completed) ? $started->diffInSeconds($completed) : null;

                    fputcsv($out, [
                        (int) $r->attempt_id,
                        (int) $r->student_id,
                        (string) ($r->student_name ?? ''),
                        (string) ($r->student_email ?? ''),
                        is_null($r->score) ? '0' : (float) $r->score,
                        is_null($duration) ? '' : (int) $duration,
                        (string) ($r->started_at ?? ''),
                        (string) ($r->completed_at ?? ''),
                        (string) ($r->graded_at ?? ''),
                    ]);
                }
                // flush each chunk
                fflush($out);
            });

            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            // Proxies/CDNs friendliness
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'              => 'no-cache',
        ]);
    }
}


