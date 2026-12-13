<?php

declare(strict_types=1);

use App\Http\Middleware\RecordSetupStep;
use Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Http\Controllers\ShowCloneCredentialsController;
use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Http\Pages\Setups\GithubCommandSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubConnectingSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoriesSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoryPreviewSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubTokenSetupPage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::page('/integrations', IntegrationsIndexPage::class)->name('integrations.index');
Route::page('/integrations/{integration}', IntegrationShowPage::class)->name('integrations.show');

// The connect script runs on the user's own machine with no session: the one-time code is its only way in.
Route::get('/integrations/github/{code}.sh', ShowConnectScriptController::class)
    ->where('code', '[0-9a-f]{64}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:30,1')
    ->name('integrations.script');

Route::post('/integrations/imports/credentials', ShowCloneCredentialsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:60,1')
    ->name('integrations.imports.credentials');

Route::post('/integrations/github/connect', UpdateIntegrationAccountController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->name('integrations.connect');

Route::page('/setup/github', GithubSetupPage::class)->middleware(RecordSetupStep::class)->name('setup.connect.github');
Route::page('/setup/github/command', GithubCommandSetupPage::class)->name('setup.connect.github.command');
Route::page('/setup/github/token', GithubTokenSetupPage::class)->name('setup.connect.github.token');
Route::post('/setup/github/account', ConnectGithubTokenSetupController::class)->name('setup.connect.github.account.store');
Route::page('/setup/github/repositories', GithubRepositoriesSetupPage::class)->name('setup.connect.github.repositories');
Route::page('/setup/github/repositories/preview', GithubRepositoryPreviewSetupPage::class)->name('setup.connect.github.repositories.preview');
Route::post('/setup/github/repositories', CreateRepositoryImportSetupController::class)->name('setup.connect.github.repositories.store');
Route::page('/setup/github/connecting', GithubConnectingSetupPage::class)->name('setup.connect.github.connecting');
