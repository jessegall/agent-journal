<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPageCatalogue;
use Domain\Sequences\Http\Controllers\ChangeSequenceController;
use Domain\Sequences\Http\Controllers\DefineSequenceController;
use Domain\Sequences\Http\Controllers\SequenceRunsController;
use Domain\Sequences\Http\Controllers\SequencesController;
use Domain\Sequences\Http\Controllers\StartSequenceRunController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Sequences'])->group(function (): void {
    Route::get('sequences', SequencesController::class)
        ->name('sequences.index')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('sequences/new', SequencesController::class)
        ->name('sequences.new')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('sequences/runs', SequenceRunsController::class)
        ->name('sequences.runs')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('sequences/{sequence}/edit', SequencesController::class)
        ->name('sequences.edit')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('sequences/{sequence}', SequencesController::class)
        ->name('sequences.sequence')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('sequences/runs/{run}', SequenceRunsController::class)
        ->name('sequences.run')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::post('sequences/create', DefineSequenceController::class)
        ->name('sequences.define-sequence');

    Route::post('sequences/{sequence}/runs', StartSequenceRunController::class)
        ->whereUlid('sequence')
        ->name('sequences.start-run');

    Route::patch('sequences/{sequence}', ChangeSequenceController::class)
        ->name('sequences.change-sequence');
});
