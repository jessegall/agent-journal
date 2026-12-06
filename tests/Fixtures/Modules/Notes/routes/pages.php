<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPageCatalogue;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Modules\Notes\Http\Controllers\NotesPageController;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('notes', NotesPageController::class)
        ->name('notes.index')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('notes/collections/{collection}', NotesPageController::class)
        ->name('notes.collection')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
});
