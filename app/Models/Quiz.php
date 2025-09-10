<?php
// Author: Chong Pei Lee
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'level',
        'is_published',
        'time_limit_minutes',
        'duration_minutes',
        'teacher_id'
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
        'duration_minutes' => 'integer',
        'is_published' => 'boolean',
        'time_limit_minutes' => 'integer'

    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    protected static function booted()
    {
        static::deleting(function (Quiz $quiz) {
            \DB::transaction(function () use ($quiz) {
                foreach ($quiz->attempts as $att) {
                    if (method_exists($att, 'attemptAnswers')) {
                        $att->attemptAnswers()->delete();
                    }
                }
                foreach ($quiz->questions as $q) {
                    if (method_exists($q, 'answers')) {
                        $q->answers()->delete();
                    }
                }
                $quiz->attempts()->delete();
                $quiz->questions()->delete();
            });
        });
    }

}
