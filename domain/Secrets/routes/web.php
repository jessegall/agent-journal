<?php

declare(strict_types=1);

use App\Http\Middleware\SensitiveRoute;
use Domain\Secrets\Http\Controllers\CreateSecretController;
use Domain\Secrets\Http\Controllers\ReplaceSecretController;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;

// A value is kept as it is typed, the spaces around it included.
Route::post('/secrets', CreateSecretController::class)
    ->withoutMiddleware([TrimStrings::class])
    ->middleware('throttle:20,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('secrets.store');
Route::post('/secrets/{secret}/replace', ReplaceSecretController::class)
    ->withoutMiddleware([TrimStrings::class])
    ->middleware('throttle:20,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('secrets.replace');
