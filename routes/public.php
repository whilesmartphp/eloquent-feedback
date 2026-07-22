<?php

use Illuminate\Support\Facades\Route;
use Whilesmart\Feedback\Http\Controllers\TestimonialController;

Route::get('testimonials', [TestimonialController::class, 'index']);
