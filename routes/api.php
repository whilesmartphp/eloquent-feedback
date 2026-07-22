<?php

use Illuminate\Support\Facades\Route;
use Whilesmart\Feedback\Http\Controllers\FeedbackController;

Route::get('feedback/summary', [FeedbackController::class, 'summary']);
Route::apiResource('feedback', FeedbackController::class)->only(['index', 'show', 'update', 'destroy']);
