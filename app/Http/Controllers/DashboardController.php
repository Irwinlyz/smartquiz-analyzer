<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Models\Quiz;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function __invoke(Request $request)
    {
        $user = $request->user();

        // If you don't have a policy, uncomment the fallback:
        $isManager = Gate::allows('manage', Quiz::class)
            || in_array($user->role, ['teacher','admin'], true);

        $recentQuizzes    = collect();
        $availableQuizzes = collect();

        if ($isManager) {
            $recentQuizzes = Quiz::query()
                ->withCount('questions')
                ->when($user->role === 'teacher' && \Schema::hasColumn('quizzes','teacher_id'),
                    fn($q) => $q->where('teacher_id', $user->id))
                ->orderByDesc('updated_at')
                ->take(6)->get();
        }

        $availableQuizzes = Quiz::query()
            ->where('is_published', true)
            ->withCount('questions')
            ->orderByDesc('updated_at')
            ->take(6)->get();

        return view('dashboard', compact('recentQuizzes','availableQuizzes'));
    }
}
