<?php

declare(strict_types=1);

use App\Http\Controllers\Home\HomeController;
use App\Http\Middleware\Web\OpenSetupOnEntry;
use App\Http\Navigation\DeclaredPages;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('/', HomeController::class)
        ->middleware(OpenSetupOnEntry::class)
        ->name('home')
        ->defaults(DeclaredPages::PAGE_MARK, true);
});
