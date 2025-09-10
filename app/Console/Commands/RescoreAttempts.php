<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\QuizAttempt;
use App\Models\Question;
use App\Http\Controllers\AttemptController;

class RescoreAttempts extends Command
{
    protected $signature = 'quiz:rescore {attempt_id?}';
    protected $description = 'Recalculate scores for quiz attempts';

    public function handle()
    {
        // 👇 ADD THIS at the top of handle()
        $scorer = app(AttemptController::class);

        $id = $this->argument('attempt_id');
        $query = QuizAttempt::query()->with(['quiz.questions', 'answers']);

        if ($id) {
            $query->where('id', $id);
        }

        $count = 0;

        foreach ($query->get() as $attempt) {
            $auto = 0;
            $max  = 0;

            foreach ($attempt->quiz->questions as $q) {
                $ans = $attempt->answers->firstWhere('question_id', $q->id);
                if (!$ans) continue;

                $max   += $scorer->pointsForQuestion($q);
                $isCorrect = $scorer->isCorrectForQuestion($q, $ans->student_answer);

                if ($isCorrect) {
                    $auto += $scorer->pointsForQuestion($q);
                    $ans->is_correct = true;
                    $ans->awarded = $scorer->pointsForQuestion($q);
                } else {
                    $ans->is_correct = false;
                    $ans->awarded = 0;
                }
                $ans->save();
            }

            $attempt->auto_score = $auto;
            $attempt->max_score  = $max;
            $attempt->score      = ($attempt->manual_score ?? 0) + $auto;
            $attempt->save();
            $count++;
        }

        $this->info("Rescored {$count} attempt(s).");
    }
}
