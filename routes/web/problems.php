<?php

declare(strict_types=1);

use App\Http\Controllers\Problems\ChangeProblemController;
use App\Http\Controllers\Problems\RequestAboutProblemController;
use Illuminate\Support\Facades\Route;

// The owner's problems actions: anyone else is refused before the route, with nothing about a problem.
Route::middleware(['web', 'auth', 'journal.user', 'journal.problem-owner', 'throttle:30,1'])
    ->prefix('problems')
    ->name('problems.')
    ->group(function (): void {
        Route::post('action', ChangeProblemController::class)->name('change');
        Route::post('help', RequestAboutProblemController::class)->name('help');
    });
