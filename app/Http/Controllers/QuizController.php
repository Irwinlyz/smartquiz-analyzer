<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class QuizController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Student discover page
public function browse(Request $request)
{
    $q = Quiz::query();

    // STATUS: only filter if user picked something
    if ($request->filled('status')) {
        if ($request->status === 'open' && Schema::hasColumn('quizzes','is_published')) {
            $q->where('is_published', true);
        } elseif ($request->status === 'closed' && Schema::hasColumn('quizzes','is_published')) {
            $q->where('is_published', false);
        }
        // If you use opens_at/closes_at instead, swap in time-window logic here.
    }

    // SEARCH: title (and category if it exists). Guard 'description' because your table doesn't have it.
    if ($s = trim((string) $request->q)) {
        $q->where(function ($x) use ($s) {
            $x->where('title', 'like', "%{$s}%");
            if (Schema::hasColumn('quizzes', 'category')) {
                $x->orWhere('category', 'like', "%{$s}%");
            }
            // Only include this if you DO have the column:
            if (Schema::hasColumn('quizzes', 'description')) {
                $x->orWhere('description', 'like', "%{$s}%");
            }
        });
    }

    // CATEGORY: only apply if column exists and a value is chosen
    if ($cat = $request->input('cat')) {
        if ($cat !== '' && Schema::hasColumn('quizzes','category')) {
            $q->where('category', $cat);
        }
    }

    $quizzes = $q->withCount('questions')
                 ->orderByDesc('updated_at')
                 ->paginate(10)
                 ->withQueryString();

    // Build the category dropdown from existing data (will show “one” if that's all you have)
    $categories = Schema::hasColumn('quizzes','category')
        ? Quiz::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')
        : collect();

    return view('quizzes.browse', compact('quizzes','categories'));
}
    // Manage list (teacher/admin)
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Quiz::query()->withCount('questions');

        if ($user->role === 'teacher' && \Schema::hasColumn('quizzes', 'teacher_id')) {
            $query->where('teacher_id', $user->id);
        }

        if ($s = $request->q) {
            $query->where(function ($x) use ($s) {
                $x->where('title', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%");
            });
        }
        if ($request->status === 'published')
            $query->where('is_published', true);
        if ($request->status === 'draft')
            $query->where('is_published', false);

        $quizzes = $query->orderByDesc('updated_at')->paginate(10);

        return view('quizzes.index', compact('quizzes'));
    }

    public function create()
    {
        $this->authorizeTeacher();
        return view('quizzes.create');
    }

    public function store(Request $request)
    {
        $this->authorizeTeacher();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'level' => ['required', 'in:easy,medium,hard'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['required', 'boolean'],
        ]);

        $quiz = new Quiz();

        // title is universal
        if (Schema::hasColumn('quizzes', 'title')) {
            $quiz->title = $data['title'];
        }

        if (Schema::hasColumn('quizzes', 'description')) {
            $quiz->description = $data['description'] ?? null;
        }

        if (Schema::hasColumn('quizzes', 'level')) {
            $quiz->level = $data['level'];
        }

        if (Schema::hasColumn('quizzes', 'is_published')) {
            $quiz->is_published = (bool) $data['is_published'];
        }

        $minutes = (int) ($data['time_limit_minutes'] ?? 0);
        if (Schema::hasColumn('quizzes', 'time_limit_minutes')) {
            $quiz->time_limit_minutes = $minutes;
        }
        if (Schema::hasColumn('quizzes', 'duration_minutes')) {
            $quiz->duration_minutes = $minutes;
        }

        if (Schema::hasColumn('quizzes', 'teacher_id')) {
            $quiz->teacher_id = \Auth::id();
        }

        $quiz->save();

        return redirect()->route('quizzes.edit', $quiz)
            ->with('status', 'Quiz created. Now add questions.');
    }

    public function update(Request $request, Quiz $quiz)
    {
        $this->authorizeWrite($quiz);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'level' => ['required', 'in:easy,medium,hard'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['required', 'boolean'],
        ]);

        $updates = [];

        if (Schema::hasColumn('quizzes', 'title')) {
            $updates['title'] = $data['title'];
        }

        if (Schema::hasColumn('quizzes', 'description')) {
            $updates['description'] = $data['description'] ?? null;
        }

        if (Schema::hasColumn('quizzes', 'level')) {
            $updates['level'] = $data['level'];
        }

        if (Schema::hasColumn('quizzes', 'is_published')) {
            $updates['is_published'] = (bool) $data['is_published'];
        }

        $minutes = (int) ($data['time_limit_minutes'] ?? 0);
        if (Schema::hasColumn('quizzes', 'time_limit_minutes')) {
            $updates['time_limit_minutes'] = $minutes;
        }
        if (Schema::hasColumn('quizzes', 'duration_minutes')) {
            $updates['duration_minutes'] = $minutes;
        }

        if (!empty($updates)) {
            $quiz->update($updates);
        }

        return redirect()->route('quizzes.show', $quiz)
            ->with('status', 'Quiz saved.');
    }



    public function show(Request $request, Quiz $quiz)
    {
        $user = $request->user();

        // Students may only view published quizzes
        if ($user->role === 'student' && !$quiz->is_published) {
            abort(404);
        }

        $recentAttempts = method_exists($quiz, 'attempts')
            ? $quiz->attempts()->with('student')->latest()->take(10)->get()
            : collect();

        return view('quizzes.show', [
            'quiz' => $quiz->loadCount('questions'),
            'recentAttempts' => $recentAttempts,
        ]);
    }

    public function edit(Quiz $quiz)
    {
        $this->authorizeWrite($quiz);
        return view('quizzes.edit', compact('quiz'));
    }

    public function destroy(Quiz $quiz)
    {
        $this->authorizeWrite($quiz);

        \DB::transaction(function () use ($quiz) {
            // if you store attempt answers per attempt:
            foreach ($quiz->attempts as $att) {
                if (method_exists($att, 'attemptAnswers')) {
                    $att->attemptAnswers()->delete();
                }
            }
            // if you store per-question answers:
            foreach ($quiz->questions as $q) {
                if (method_exists($q, 'answers')) {
                    $q->answers()->delete();
                }
            }
            $quiz->attempts()->delete();
            $quiz->questions()->delete();
            $quiz->delete();
        });

        return redirect()->route('quizzes.index')->with('status', 'Quiz deleted.');
    }


    public function leaderboard(Quiz $quiz)
    {
        $attempts = \App\Models\QuizAttempt::with('student')
            ->where('quiz_id', $quiz->id)
            ->where('status', 'graded')
            ->whereNotNull('released_at')
            ->orderByDesc('score')
            ->take(50)
            ->get();

        return view('quizzes.leaderboard', compact('quiz', 'attempts'));
    }

    


    public function analytics(Quiz $quiz)
    {
        $stats = [
            'attempts' => \App\Models\QuizAttempt::where('quiz_id', $quiz->id)->count(),
            'avg' => \App\Models\QuizAttempt::where('quiz_id', $quiz->id)->avg('score'),
            'max' => \App\Models\QuizAttempt::where('quiz_id', $quiz->id)->max('score'),
            'min' => \App\Models\QuizAttempt::where('quiz_id', $quiz->id)->min('score'),
        ];
        return view('quizzes.analytics', compact('quiz', 'stats'));
    }

    public function exportCsv(Quiz $quiz)
    {
        $rows = \App\Models\QuizAttempt::where('quiz_id', $quiz->id)
            ->with('student')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($a) {
                return [
                    'student' => $a->student->email ?? '—',
                    'score' => $a->score ?? 0,
                    'started' => $a->started_at ?? $a->created_at,
                    'completed' => $a->completed_at,
                ];
            });

        $filename = 'quiz_' . $quiz->id . '_attempts.csv';
        $h = fopen('php://temp', 'r+');
        fputcsv($h, array_keys($rows->first() ?? ['student', 'score', 'started', 'completed']));
        foreach ($rows as $r)
            fputcsv($h, $r);
        rewind($h);

        return response(stream_get_contents($h), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    // ---- simple guards (if no policies) ----
    protected function authorizeTeacher(): void
    {
        $u = Auth::user();
        if (!$u || !in_array($u->role, ['teacher', 'admin'], true))
            abort(403);
    }

    protected function authorizeWrite(Quiz $quiz): void
    {
        $u = Auth::user();
        if (!$u)
            abort(401);
        if ($u->role === 'admin')
            return;
        if ($u->role === 'teacher' && \Schema::hasColumn('quizzes', 'teacher_id') && $quiz->teacher_id === $u->id)
            return;
        abort(403);
    }
}
