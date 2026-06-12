<?php

use App\Http\Controllers\Admin\BoothController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\FormFieldController;
use App\Http\Controllers\Admin\SubmissionController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', HomeController::class)->name('home');

// Public registration (two-panel view)
Route::get('/register', [RegistrationController::class, 'show'])->name('register.show');
Route::post('/register', [RegistrationController::class, 'store'])->name('register.store');
Route::get('/register/thanks', [RegistrationController::class, 'thanks'])->name('register.thanks');
Route::get('/register/interview/{submission}', [RegistrationController::class, 'interview'])->name('register.interview');

// AI assistant chat API
Route::middleware('throttle:30,1')->prefix('api/chat')->name('api.chat.')->group(function (): void {
    Route::post('/send', [ChatController::class, 'send'])->name('send');
    Route::post('/interview', [ChatController::class, 'sendInterview'])->name('interview');
    Route::get('/history/{sessionId}', [ChatController::class, 'history'])->name('history');
});

// Admin
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('events', EventController::class);
    Route::resource('booths', BoothController::class);
    Route::resource('form-fields', FormFieldController::class)->parameters([
        'form-fields' => 'formField',
    ]);

    Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('submissions/{submission}/interview', [SubmissionController::class, 'interview'])->name('submissions.interview');
});
