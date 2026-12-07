<?php

declare(strict_types=1);

use Domain\Profiles\Http\Controllers\ReadProfileLanguageController;
use Domain\Profiles\Http\Controllers\ShowProfileDraftController;
use Domain\Profiles\Http\Controllers\ShowProfileRunController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->prefix('profiles')->name('scripts.')->group(function (): void {
    Route::post('/draft/show', ShowProfileDraftController::class)->name('draft.show');
    Route::post('/language', ReadProfileLanguageController::class)->name('language');
    Route::post('/runs/show', ShowProfileRunController::class)->name('runs.show');
});
