<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Drafts\DraftPreviewController;
use App\Deprecated\Http\Controllers\Drafts\DraftQuestionsController;
use App\Deprecated\Http\Controllers\Home\HomeController;
use App\Deprecated\Http\Controllers\Receipts\WriteReceiptController;
use App\Deprecated\Http\Controllers\Records\RecordMenuController;
use App\Deprecated\Http\Controllers\Search\SearchHitsController;
use App\Deprecated\Http\Controllers\Search\SearchSourcesController;
use App\Deprecated\Http\Middleware\Web\OpenSetupOnEntry;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::post('drafts/questions', DraftQuestionsController::class)->name('drafts.questions');
    Route::post('drafts/preview', DraftPreviewController::class)->name('drafts.preview');
    Route::get('writes/receipts/{key}', WriteReceiptController::class)
        ->where('key', '[A-Za-z0-9-]{1,128}')
        ->name('writes.receipt');
    Route::get('records/menu', RecordMenuController::class)->name('records.menu');
    Route::get('search/hits', SearchHitsController::class)->name('search.hits');
    Route::get('search/sources', SearchSourcesController::class)->name('search.sources');
    Route::get('/', HomeController::class)
        ->middleware(OpenSetupOnEntry::class)
        ->name('home')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
});
