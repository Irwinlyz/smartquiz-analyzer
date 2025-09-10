<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id','student_id','score','detail',
        'started_at','completed_at','graded_at',
        'auto_score','manual_score','max_score',
        'status','released_at',
        'penalty_score',
    ];

    protected $casts = [
        'detail'       => 'array',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
        'graded_at'    => 'datetime',
        'released_at'  => 'datetime',
        // use float for scoring fields (not integer)
        'auto_score'   => 'float',
        'manual_score' => 'float',
        'max_score'    => 'float',
        'score'        => 'float',
        'penalty_score'=> 'float',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    // Keep a single canonical relation name for clarity
    public function answers()
    {
        return $this->hasMany(AttemptAnswer::class, 'attempt_id');
    }

    // (Optional) convenience accessor
    public function getPercentAttribute(): ?float
    {
        if ($this->max_score > 0) {
            return round(($this->score / $this->max_score) * 100, 2);
        }
        return null;
    }
}
