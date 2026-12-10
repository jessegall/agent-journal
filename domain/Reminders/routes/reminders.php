<?php

declare(strict_types=1);

use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use Domain\Reminders\Http\Controllers\RemindersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Reminders'])
    ->prefix('reminders')
    ->name('reminders.')
    ->group(function (): void {
        Route::get('', RemindersController::class)->name('list')->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    });
