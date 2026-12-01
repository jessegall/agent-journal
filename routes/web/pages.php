<?php

declare(strict_types=1);

use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\Runtimes\RuntimesController;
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
});
