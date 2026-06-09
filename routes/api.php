<?php

use App\Http\Controllers\AiIntentController;
use App\Http\Controllers\DialogflowToolController;
use Illuminate\Support\Facades\Route;

Route::post('/analyze-intent', [AiIntentController::class, 'analyze']);

Route::middleware('dialogflow.tool')->prefix('tools')->group(function () {
    Route::get('/sessions/{sessionKey}/info', [DialogflowToolController::class, 'eventInfoBySession']);
    Route::get('/sessions/{sessionKey}/booths', [DialogflowToolController::class, 'listBoothsBySession']);
    Route::get('/sessions/{sessionKey}/booths/search', [DialogflowToolController::class, 'searchBoothsBySession']);
    Route::get('/sessions/{sessionKey}/visitor', [DialogflowToolController::class, 'visitorProfileBySession']);
});
