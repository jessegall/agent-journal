<?php

declare(strict_types=1);

use App\Http\Controllers\Problems\AskAboutProblemController;
use App\Http\Controllers\Problems\ChangeProblemController;
use App\Http\Controllers\Problems\SetProblemRepairController;
use Illuminate\Support\Facades\Route;

// The owner's Problems actions: anyone else is refused before the route, with nothing about a problem.
Route::middleware(['web', 'auth', 'journal.user', 'journal.problem-owner', 'throttle:30,1'])
    ->prefix('problems')
    ->name('problems.')
    ->group(function (): void {
        Route::post('action', ChangeProblemController::class)->name('change');
        Route::post('help', AskAboutProblemController::class)->name('help');
        Route::put('settings', SetProblemRepairController::class)->name('settings');
    });
