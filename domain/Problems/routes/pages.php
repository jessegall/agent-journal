<?php

declare(strict_types=1);

use Domain\Problems\Http\Controllers\ChangeProblemController;
use Domain\Problems\Http\Controllers\RecordBrowserErrorsController;
use Domain\Problems\Http\Controllers\RequestProblemHelpController;
use Illuminate\Support\Facades\Route;

// The owner's problems actions: anyone else is refused before the route, with nothing about a problem.
Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Problems', 'journal.problem-owner', 'throttle:30,1'])
    ->prefix('problems')
    ->name('problems.')
    ->group(function (): void {
        Route::post('action', ChangeProblemController::class)->name('change');
        Route::post('help', RequestProblemHelpController::class)->name('help');
        Route::post('browser-errors', RecordBrowserErrorsController::class)->name('browser-errors');
    });
