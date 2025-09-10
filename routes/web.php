<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\AttemptController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ProfileController;

/*
|--------------------------------------------------------------------------
| Public / Guest
|--------------------------------------------------------------------------
*/
Route::view('/', 'home')->name('home');
Route::view('/about', 'about')->name('about');

// Guest auth
Route::middleware('guest')->group(function () {
    Route::get('/login',    [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login',   [\App\Http\Controllers\Auth\LoginController::class, 'login']);
    Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register',[\App\Http\Controllers\Auth\RegisterController::class, 'register']);
});

// Disable duplicate prebuilt routes
Auth::routes([
    'login'    => false,
    'register' => false,
]);

// Logout
Route::post('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])
    ->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Dashboard (single entry point)
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Quizzes (all authenticated users can read/browse/show)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/quizzes/browse', [QuizController::class, 'browse'])->name('quizzes.browse');
    Route::resource('quizzes', QuizController::class)->only(['index','show']);

    // Attempts (student flow)
    Route::get('quizzes/{quiz}/start',   [AttemptController::class, 'create'])->name('attempts.start');
    Route::post('quizzes/{quiz}/take',   [AttemptController::class, 'store'])->name('attempts.take'); // begin attempt
    Route::get('attempts/{attempt}',     [AttemptController::class, 'show'])->name('attempts.show');  // show result page
    Route::post('attempts/{attempt}/submit', [AttemptController::class, 'submit'])->name('attempts.submit');
    Route::get('attempts/{attempt}/review', [AttemptController::class, 'review'])->name('attempts.review');
    Route::get('attempts/history', [AttemptController::class, 'history'])->name('attempts.history');
});

/*
|--------------------------------------------------------------------------
| Teacher / Admin (quiz CRUD, questions, analytics, leaderboards)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth','teacher'])->group(function () {
    Route::resource('quizzes', QuizController::class)->only(['create','store','edit','update','destroy']);

    // Nested questions under quizzes
    Route::get('quizzes/{quiz}/questions', [QuestionController::class, 'index'])->name('questions.index');
    Route::get('quizzes/{quiz}/questions/create', [QuestionController::class, 'create'])->name('questions.create');
    Route::post('quizzes/{quiz}/questions', [QuestionController::class, 'store'])->name('questions.store');
    Route::get('quizzes/{quiz}/questions/{question}/edit', [QuestionController::class, 'edit'])->name('questions.edit');
    Route::put('quizzes/{quiz}/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
    Route::delete('quizzes/{quiz}/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

    // Manual grading (teacher)
    Route::get('attempts/{attempt}/mark', [AttemptController::class, 'mark'])->name('attempts.mark');
    Route::patch('attempts/{attempt}/grade', [AttemptController::class, 'manualGrade'])->name('attempts.manual_grade');

    // Analytics, Leaderboard, Export
    Route::get('quizzes/{quiz}/analytics', [QuizController::class,'analytics'])->name('quizzes.analytics');
    Route::get('quizzes/{quiz}/leaderboard', [QuizController::class,'leaderboard'])->name('quizzes.leaderboard');
    Route::get('quizzes/{quiz}/export', [QuizController::class,'exportCsv'])->name('quizzes.export');
});

/*
|--------------------------------------------------------------------------
| Audit Logs (admin only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth','admin','can:viewAny,App\Models\AuditLog'])->group(function () {
    Route::get('/audit-logs', [AuditLogController::class,'index'])->name('audit.logs.index');
});

/*
|--------------------------------------------------------------------------
| Profile (all users)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::view('/profile', 'profile.show')->name('profile.show');
});

/*
|--------------------------------------------------------------------------
| Fallback
|--------------------------------------------------------------------------
*/
Route::fallback(fn () => redirect()->route('home'));
