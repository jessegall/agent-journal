<?php

declare(strict_types=1);

use App\Connections\ConnectionsOwnerCheck;
use App\Connections\IntegrationsEnabledCheck;
use App\Http\Controllers\Connections\ConnectPagesController;
use App\Http\Controllers\Connections\IntegrationsController;
use App\Http\Controllers\Connections\ProjectsController;
use App\Navigation\DeclaredPages;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('connections/devices/{code}', [ConnectPagesController::class, 'device'])
        ->name('connections.device')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('connections/projects', [ProjectsController::class, 'index'])
        ->name('connections.projects')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('connections/projects/link', [ProjectsController::class, 'link'])
        ->name('connections.projects.link')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('connections/integrations', IntegrationsController::class)
        ->name('connections.integrations')
        ->middleware('journal.check:'.IntegrationsEnabledCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
});
