<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttemptAnswer extends Model
{
    protected $fillable = [
        'attempt_id','question_id',
        'student_answer','is_correct','needs_grading','awarded',
    ];

    protected $casts = [
        'is_correct'     => 'boolean',
        'needs_grading'  => 'boolean',
        'awarded'        => 'float', // store as float for consistency
    ];

    public function attempt()
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    // Remove if you do not have an 'answers' table/model:
    // public function answer() { return $this->belongsTo(Answer::class); }
}
