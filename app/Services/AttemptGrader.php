<?php
// Author: Chong Pei Lee
namespace App\Services;

use App\Contracts\ScoringStrategy;
use App\Models\Question;
use App\Strategies\Scoring\ExactMatchStrategy;
use App\Strategies\Scoring\PartialCreditStrategy;
use App\Strategies\Scoring\NegativeMarkingStrategy;

class AttemptGrader
{
    /** Decide which strategy to use based on Question meta */
    public function pick(Question $q): ScoringStrategy
    {
        // Prefer an explicit $q->scoring (e.g. 'exact','partial','negative').
        // Otherwise, infer from $q->type if you want:
        $scoring = $q->scoring ?? match ($q->type) {
            'mcq'   => 'exact',
            'tf'    => 'exact',
            'short' => 'exact', // still returns 0 unless equal; teacher can override later
            default => 'exact',
        };

        return match ($scoring) {
            'partial'  => app(PartialCreditStrategy::class),
            'negative' => app(NegativeMarkingStrategy::class),
            default    => app(ExactMatchStrategy::class),
        };
    }

    /** Grade one question using the right strategy (returns awarded marks as float) */
    public function score(Question $q, mixed $studentAnswer): float
    {
        $strategy = $this->pick($q);
        return $strategy->score($q, $studentAnswer);
    }
}
