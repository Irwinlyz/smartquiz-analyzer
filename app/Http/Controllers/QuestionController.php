<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Arr;

class QuestionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth','teacher']); // adjust if you use policies
    }

    // ======= WEB (Blade) – NESTED =======

    private function asArray($maybeJson)
    {
        if (is_array($maybeJson)) return $maybeJson;
        if (is_string($maybeJson) && $maybeJson !== '') {
            $decoded = json_decode($maybeJson, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }
    public function index(Quiz $quiz)
    {
        $raw = Question::where('quiz_id', $quiz->id)->get();

        $questions = $raw->map(function ($q) {
            // $q->data may already be array (if cast), or a JSON string
            $data = $this->asArray($q->data);

            $q->text    = $data['prompt']  ?? ($q->text ?? '');
            $q->options = $data['options'] ?? [];
            $q->points  = $q->marks ?? $q->points ?? 1;
            // normalize type label for view (optional)
            $mapIn = ['mcq' => 'multiple', 'tf' => 'single', 'short' => 'short'];
            $q->type = $mapIn[$q->type] ?? $q->type;

            return $q;
        });

        return view('questions.index', compact('quiz', 'questions'));
    }

    public function create(Quiz $quiz)
    {
        // empty Question-like object for the form
        $question = new Question([
            'type' => 'single',
            'scoring' => 'exact',
            'marks' => 1,
            'data' => ['prompt'=>'','options'=>[]],
            'answer' => null,
        ]);
        return view('questions.create', compact('quiz','question'));
    }

    public function edit(Quiz $quiz, Question $question)
    {
        $data = $this->asArray($question->data);
        $question->text    = $data['prompt']  ?? ($question->text ?? '');
        $question->options = $data['options'] ?? [];
        $question->points  = $question->marks ?? $question->points ?? 1;

        $mapIn = ['mcq'=>'multiple', 'tf'=>'single', 'short'=>'short'];
        $question->type = $mapIn[$question->type] ?? $question->type;

        return view('questions.edit', compact('quiz','question'));
    }

    // ======= API-like handlers used by the form POSTS =======

    public function store(Request $request, Quiz $quiz)
    {
        
        // translate from Blade form fields to your internal schema
        $formType = $request->input('type'); // single|multiple|short
        $type = match($formType){
            'multiple' => 'mcq',
            'single'   => 'mcq',     // single-choice MCQ
            'short'    => 'short',
            default    => 'mcq',
        };

        $validated = $request->validate([
            'text'    => ['required','string','max:2000'],
            'type'    => ['required','in:single,multiple,short'],
            'points'  => ['required','numeric','min:1'],
            'scoring' => ['required','in:exact,partial,negative'],
            'options' => [$formType === 'short' ? 'nullable' : 'required','string'], // textarea lines
            'answer'  => ['nullable','string'],
            'answer_multi' => ['nullable','string'],
        ]);

        $options = null;
        if ($formType !== 'short') {
            $opts = preg_split('/\R+/', (string)$validated['options']);
            $options = array_values(array_filter(array_map('trim',$opts), fn($v)=>$v!==''));
        }

        $answer = null;
        if ($formType === 'multiple') {
            // expects indices like "1,3"
            $answer = $this->normalizeAnswer('mcq', $validated['answer_multi'] ?? '');
        } elseif ($formType === 'single') {
            // store single correct index or value; here we store as string
            $answer = (string)($validated['answer'] ?? '');
        } else {
            $answer = (string)($validated['answer'] ?? '');
        }

        $payload = [
            'quiz_id' => $quiz->id,
            'type'    => $type,
            'scoring' => $validated['scoring'],
            'marks'   => (float)$validated['points'],
            'penalty' => null,
            'text'    => $validated['text'], 
            'data'    => [
                'prompt'  => $validated['text'],
                'options' => $options,
            ],
            'answer'  => $answer,
        ];

        $question = Question::create($payload);

        return redirect()->route('questions.index',$quiz)->with('status','Question added.');
    }

    private function linesToArray(?string $s): array
    {
        if (!$s) return [];
        $parts = preg_split('/\R+/', $s);
        return array_values(array_filter(array_map('trim', $parts), fn($v)=>$v!==''));
    }

    private function normalizeAnswerForType(string $formType, ?string $ansSingle, ?string $ansMulti)
    {
        if ($formType === 'multiple') {
            // "1,3" => ['1','3'] (or keep ints if you prefer)
            $parts = preg_split('/[,\s;]+/', (string)$ansMulti);
            return array_values(array_filter(array_map('trim', $parts), fn($v)=>$v!==''));
        }
        // single or short => string
        return (string)($ansSingle ?? '');
    }
    public function update(Request $request, Quiz $quiz, Question $question)
    {
        $formType = $request->input('type'); // single|multiple|short
        $type = match($formType){
            'multiple' => 'mcq',
            'single'   => 'mcq',
            'short'    => 'short',
            default    => 'mcq',
        };

        $validated = $request->validate([
            'text'    => ['required','string','max:2000'],
            'type'    => ['required','in:single,multiple,short'],
            'points'  => ['required','numeric','min:1'],
            'scoring' => ['required','in:exact,partial,negative'],
            'options' => [$formType === 'short' ? 'nullable' : 'required','string'],
            'answer'  => ['nullable','string'],
            'answer_multi' => ['nullable','string'],
        ]);

        $options = null;
        if ($formType !== 'short') {
            $opts = preg_split('/\R+/', (string)$validated['options']);
            $options = array_values(array_filter(array_map('trim',$opts), fn($v)=>$v!==''));
        }

        $answer = null;
        if ($formType === 'multiple') {
            $answer = $this->normalizeAnswer('mcq', $validated['answer_multi'] ?? '');
        } elseif ($formType === 'single') {
            $answer = (string)($validated['answer'] ?? '');
        } else {
            $answer = (string)($validated['answer'] ?? '');
        }

        $question->update([
            'type'    => $type,
            'scoring' => $validated['scoring'],
            'marks'   => (float)$validated['points'],
            'text'    => $validated['text'],   
            'data'    => [
                'prompt'  => $validated['text'],
                'options' => $options,
            ],
            'answer'  => $answer,
        ]);

        return redirect()->route('questions.index',$quiz)->with('status','Question saved.');
    }

    public function destroy(Quiz $quiz, Question $question)
    {
        $question->delete();
        return redirect()->route('questions.index',$quiz)->with('status','Question deleted.');
    }

    // ---------- helpers ----------
    private function normalizeAnswer(string $type, $input)
    {
        if ($type === 'mcq') {
            if (is_string($input)) {
                $parts = preg_split('/[,\s;]+/',$input);
                return array_values(array_filter(array_map('trim',$parts), fn($v)=>$v!==''));
            }
            return array_values((array)$input);
        }
        return is_array($input) ? (string)reset($input) : (string)$input;
    }
}
