<?php

declare(strict_types=1);

use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\Runtimes\CancelRuntimeRequestController;
use App\Http\Controllers\Runtimes\ResolveRuntimeRequestController;
use App\Http\Controllers\Runtimes\ResumeRuntimeController;
use App\Http\Controllers\Runtimes\RetryRuntimeRequestController;
use App\Http\Controllers\Runtimes\RuntimesController;
use App\Http\Controllers\Runtimes\SendRuntimeRequestAgainController;
use App\Http\Controllers\Terminal\TerminalPageController;
use App\Navigation\DeclaredPages;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('/', HomeController::class)
        ->name('home')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('web/runtimes', RuntimesController::class)
        ->name('web.runtimes')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('web/agents/{agent}/terminal', TerminalPageController::class)
        ->name('web.terminal')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('web/runtimes/{session}/release-hold', ResumeRuntimeController::class)
        ->name('web.release-runtime-hold');
    Route::post('web/runtimes/requests/{driver_request}/retry', RetryRuntimeRequestController::class)
        ->name('web.retry-runtime-request');
    Route::post('web/runtimes/requests/{driver_request}/send-again', SendRuntimeRequestAgainController::class)
        ->name('web.send-runtime-request-again');
    Route::post('web/runtimes/requests/{driver_request}/cancel', CancelRuntimeRequestController::class)
        ->name('web.cancel-runtime-request');
    Route::post('web/runtimes/requests/{driver_request}/resolve', ResolveRuntimeRequestController::class)
        ->name('web.resolve-runtime-request');
});
