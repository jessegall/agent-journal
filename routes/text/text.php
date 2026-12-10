<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Text\ReadTextController;
use App\Deprecated\Http\Controllers\Text\TextSectionsController;
use App\Deprecated\Http\Controllers\Text\TextVersionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->prefix('text')->name('text.')->group(function (): void {
    Route::get('version', TextVersionController::class)->name('version');
    Route::get('sections', TextSectionsController::class)->name('sections');
    Route::get('read', ReadTextController::class)->name('read');
});
