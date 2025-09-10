<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'text',
        'type',             // 'mcq' | 'tf' | 'short'
        'correct_answer',   // legacy mirror (nullable)
        'scoring',          // 'exact' | 'partial' | 'negative' | 'manual'
        'marks',
        'penalty',
        'data',             // array: ['prompt'=>..., 'options'=>[...]]
        'answer',           // array OR string; we normalize below
    ];

    protected $casts = [
        'data'    => 'array',
        // Keep marks & penalty numeric
        'marks'   => 'float',
        'penalty' => 'float',
    ];

    // Read: if JSON decodes, return array; else return string as-is
    public function getAnswerAttribute($value)
    {
        if (is_null($value)) return $value;
        $decoded = json_decode($value, true);
        return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $value;
    }

    public function setAnswerAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['answer'] = null; // allow NULL in DB
            return;
        }

        // Normalize multi-select arrays to a stable order of strings
        if (is_array($value)) {
            $v = array_values(array_map(fn($x) => (string)$x, $value));
            sort($v, SORT_STRING);
            $this->attributes['answer'] = json_encode($v, JSON_UNESCAPED_UNICODE);
            return;
        }

        // Single or short answer: store JSON string (not raw)
        $this->attributes['answer'] = json_encode((string)$value, JSON_UNESCAPED_UNICODE);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers()
    {
        // If you do not have a separate 'answers' table, remove this relation.
        return $this->hasMany(Answer::class, 'question_id');
    }

    // Keep 'text' mirrored to data.prompt if you rely on it in the FE
    public function setTextAttribute($value): void
    {
        $this->attributes['text'] = $value;
        $data = $this->data ?? [];
        $data['prompt'] = $value;
        // ensure we store raw JSON string for 'data' column
        $this->attributes['data'] = json_encode($data);
    }
}
