<?php

declare(strict_types=1);

use App\Http\Controllers\Connections\AskProjectExportController;
use App\Http\Controllers\Connections\ConnectProjectFolderController;
use App\Http\Controllers\Connections\GiveProjectToAgentController;
use App\Http\Controllers\Connections\ProjectsController;
use App\Http\Controllers\Connections\ReattachProjectFolderController;
use App\Http\Controllers\Connections\RemoveProjectController;
use App\Http\Controllers\Connections\RemoveProjectWorktreeController;
use App\Http\Navigation\DeclaredPages;
use App\Projects\ConnectionsOwnerCheck;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('connections/projects', [ProjectsController::class, 'index'])
        ->name('connections.projects')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('connections/projects/folders', AskProjectExportController::class)
        ->name('connections.projects.folders')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class);
    Route::post('connections/projects/connect', ConnectProjectFolderController::class)
        ->name('connections.projects.connect')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class);
    Route::post('connections/projects/{project}/agents/{agent}/choose', GiveProjectToAgentController::class)
        ->name('connections.projects.agents.choose')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class);
    Route::delete('connections/projects/{project}', RemoveProjectController::class)
        ->name('connections.projects.remove')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class);
    Route::post('connections/projects/{project}/reattach', ReattachProjectFolderController::class)
        ->name('connections.projects.reattach')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class);
    Route::delete('connections/worktrees/{tree}', RemoveProjectWorktreeController::class)
        ->name('connections.worktrees.remove')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class);
});
