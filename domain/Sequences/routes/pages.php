<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPages;
use Domain\Sequences\Http\Controllers\ChangeSequenceController;
use Domain\Sequences\Http\Controllers\DefineSequenceController;
use Domain\Sequences\Http\Controllers\SequencesController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Sequences'])->group(function (): void {
    Route::get('sequences', [SequencesController::class, 'index'])
        ->name('sequences.index')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('sequences/new', [SequencesController::class, 'create'])
        ->name('sequences.new')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('sequences/runs', [SequencesController::class, 'runs'])
        ->name('sequences.runs')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('sequences/{sequence}/edit', [SequencesController::class, 'edit'])
        ->name('sequences.edit')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('sequences/{sequence}', [SequencesController::class, 'show'])
        ->name('sequences.sequence')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('sequences/runs/{run}', [SequencesController::class, 'run'])
        ->name('sequences.run')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::post('sequences/create', DefineSequenceController::class)
        ->name('sequences.define-sequence');

    Route::patch('sequences/{sequence}', ChangeSequenceController::class)
        ->name('sequences.change-sequence');
});
