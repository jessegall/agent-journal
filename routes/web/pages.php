<?php

declare(strict_types=1);

use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\Search\SearchHitsController;
use App\Http\Controllers\Search\SearchSourcesController;
use App\Http\Middleware\Web\OpenSetupOnEntry;
use App\Http\Navigation\DeclaredPages;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('search/hits', SearchHitsController::class)->name('search.hits');
    Route::get('search/sources', SearchSourcesController::class)->name('search.sources');
    Route::get('/', HomeController::class)
        ->middleware(OpenSetupOnEntry::class)
        ->name('home')
        ->defaults(DeclaredPages::PAGE_MARK, true);
});
