<?php

declare(strict_types=1);

use Domain\Terminals\Http\Controllers\ShowStartMenuController;
use Domain\Terminals\Http\Controllers\ShowTerminalBundleController;
use Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController;
use Domain\Terminals\Http\Controllers\StartTerminalSessionController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// The journal command on the user's machine calls these with its linked folder's key, never with a session.
Route::withoutMiddleware(['auth', PreventRequestForgery::class])->middleware('throttle:60,1')->group(function (): void {
    Route::get('/terminal/bundle', ShowTerminalBundleDigestController::class)->name('terminals.bundle-digest');

    Route::get('/terminal/bundle/{digest}', ShowTerminalBundleController::class)
        ->where('digest', '[0-9a-f]{64}')
        ->name('terminals.bundle');

    Route::post('/terminal/sessions', StartTerminalSessionController::class)->name('terminals.sessions');

    Route::get('/terminal/menus/start', ShowStartMenuController::class)->name('terminals.menus.start');
});
