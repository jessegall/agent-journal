<?php

declare(strict_types=1);

use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Http\Controllers\EndTerminalChatController;
use Domain\Terminals\Http\Controllers\ShowStartMenuController;
use Domain\Terminals\Http\Controllers\ShowTerminalBundleController;
use Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController;
use Domain\Terminals\Http\Controllers\SignTerminalChatController;
use Domain\Terminals\Http\Controllers\StartTerminalSessionController;
use Domain\Terminals\Http\Controllers\WakeTerminalProgramController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// The journal command on the user's machine calls these with its linked folder's key, never with a session.
Route::withoutMiddleware(['auth', PreventRequestForgery::class])->middleware('throttle:60,1')->group(function (): void {
    Route::get('/terminal/bundle', ShowTerminalBundleDigestController::class)->name('terminals.bundle-digest');

    Route::get('/terminal/bundle/{digest}', ShowTerminalBundleController::class)
        ->where('digest', '[0-9a-f]{64}')
        ->name('terminals.bundle');

    Route::post('/terminal/sessions', StartTerminalSessionController::class)->name('terminals.sessions');

    // No cache keeps the start screen: it shows the folder's own choices.
    Route::get('/terminal/menus/v1/start', ShowStartMenuController::class)
        ->middleware('cache.headers:no_store')->name('terminals.menus.start');
});

// The waiter beside a program in a terminal asks, with the run's token, whether work waits for the program's agent.
Route::withoutMiddleware([
    'auth',
    PreventRequestForgery::class,
])->middleware(ActAsDriverRun::class)->group(function (): void {
    Route::post('/hooks/journal/terminal-wake', WakeTerminalProgramController::class)->name('terminals.wake');
    Route::post('/terminal/sessions/sign', SignTerminalChatController::class)->name('terminals.sign');
});

// The launcher ends its own run when the program closes, also a run that already ended, so closing twice succeeds.
Route::withoutMiddleware(['auth', PreventRequestForgery::class])->group(function (): void {
    Route::post('/terminal/sessions/end', EndTerminalChatController::class)->name('terminals.end');
});
