<?php

declare(strict_types=1);

use App\Http\Middleware\SensitiveRoute;
use Domain\Secrets\Http\Controllers\CreateSecretController;
use Domain\Secrets\Http\Controllers\OpenSecretController;
use Domain\Secrets\Http\Controllers\ReplaceSecretController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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

// The program that runs an agent's command asks for the value in the place of a token.
Route::post('/line-tokens/secret/{secret}', OpenSecretController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('secrets.open');

/** @deprecated The wrapper of a terminal opened before 24 December 2026 asks here, with the kind before some ids. */
Route::post('/secret-values/{kind}:{secret}', [OpenSecretController::class, 'ofNamedToken'])
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->defaults(SensitiveRoute::DEFAULT, true);
Route::post('/secret-values/{secret}', OpenSecretController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->defaults(SensitiveRoute::DEFAULT, true);
