<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\SessionRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// A coarse limit on all traffic; the controller separately limits accepted requests.
Route::post('/session-requests', [SessionRequestController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('session-requests.store');
