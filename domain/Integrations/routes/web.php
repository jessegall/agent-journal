<?php

declare(strict_types=1);
use App\Http\Middleware\ActAsDriverRun;
use App\Http\Middleware\SensitiveRoute;
use Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController;
use Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Http\Controllers\RenewIntegrationAccountController;
use Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController;
use Domain\Integrations\Http\Controllers\ShowCloneCredentialsController;
use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Http\Controllers\ShowPushCredentialsController;
use Domain\Integrations\Http\Controllers\StoreIntegrationTokenController;
use Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// The connect script runs on the user's own machine with no session: the one-time code is its only way in.
Route::get('/integrations/github/{code}.sh', ShowConnectScriptController::class)
    ->where('code', '[0-9a-f]{64}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:30,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.script');

Route::post('/integrations/imports/credentials', ShowCloneCredentialsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:60,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.imports.credentials');

Route::post('/integrations/publications/credentials', ShowPushCredentialsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:60,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.publications.credentials');

// Git in an agent's container asks with the token of its run; the run's actor decides whose account it may use.
Route::post('/integrations/git/credentials', ShowAgentGitCredentialsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware([ActAsDriverRun::class, 'throttle:120,1'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.git.credentials');

Route::post('/integrations/github/connect', UpdateIntegrationAccountController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.connect');
// The address is signed with the reads the page showed; a fresh token of the same account approves them.
Route::post('/integrations/{integration}/approve', RenewIntegrationAccountController::class)
    ->middleware(['signed', 'throttle:20,1'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.approve.store');

// The address is signed with the service, the waiting account and the reads the page showed.
Route::post('/integrations/connect/{provider}/{integration?}', StoreIntegrationTokenController::class)
    ->middleware(['signed', 'throttle:20,1'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.token.store');

Route::post('/setup/github/account', ConnectGithubTokenSetupController::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('setup.connect.github.account.store');
Route::post('/setup/github/repositories', CreateRepositoryImportSetupController::class)->name('setup.connect.github.repositories.store');
Route::get('/projects/add/github/accounts/{integration}', ChooseGithubAccountSetupController::class)->name('projects.add.github.accounts.choose');
