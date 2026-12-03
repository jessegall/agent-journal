<?php

declare(strict_types=1);

use App\Accounts\AccountOwnerCheck;
use App\Http\Navigation\DeclaredPages;
use Domain\Integrations\Http\Controllers\ConnectGithubTokenController;
use Domain\Integrations\Http\Controllers\DisconnectGithubController;
use Domain\Integrations\Http\Controllers\IntegrationsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Integrations'])->group(function (): void {
    Route::get('integrations', IntegrationsController::class)
        ->name('integrations.list')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::post('integrations/github/token', ConnectGithubTokenController::class)
        ->name('integrations.github-token')
        ->middleware(['journal.check:'.AccountOwnerCheck::class, 'throttle:6,1']);

    Route::post('integrations/github/disconnect', DisconnectGithubController::class)
        ->name('integrations.github-disconnect')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
});
