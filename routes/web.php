<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\SessionRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/session-requests', [SessionRequestController::class, 'store'])
    ->middleware('throttle:session-requests')
    ->name('session-requests.store');
