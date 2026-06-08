<?php

use App\Http\Controllers\BoothController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\QaChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
Route::post('/events', [EventController::class, 'store'])->name('events.store');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

Route::get('/events/{event}/booths/create', [BoothController::class, 'create'])->name('events.booths.create');
Route::post('/events/{event}/booths', [BoothController::class, 'store'])->name('events.booths.store');

Route::get('/events/{event}/register', [EventRegistrationController::class, 'create'])->name('events.register.create');
Route::post('/events/{event}/register', [EventRegistrationController::class, 'store'])->name('events.register.store');

Route::middleware('event.registered')->group(function () {
    Route::get('/events/{event}/qa', [QaChatController::class, 'show'])->name('events.qa.show');
    Route::post('/events/{event}/qa/start', [QaChatController::class, 'start'])->name('events.qa.start');
    Route::post('/events/{event}/qa/ask', [QaChatController::class, 'ask'])->name('events.qa.ask');
});
