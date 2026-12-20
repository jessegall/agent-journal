<?php

declare(strict_types=1);
use App\Http\Middleware\SensitiveRoute;
use Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController;
use Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController;
use Domain\Integrations\Http\Controllers\RelayGitController;
use Domain\Integrations\Http\Controllers\RenewConnectCodeController;
use Domain\Integrations\Http\Controllers\RenewIntegrationAccountController;
use Domain\Integrations\Http\Controllers\ShowCloneCredentialsController;
use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Http\Controllers\ShowPushCredentialsController;
use Domain\Integrations\Http\Controllers\StoreIntegrationTokenController;
use Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController;
use Domain\Integrations\Http\Middleware\ActAsGitCaller;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// The connect script runs on the user's own machine with no session: the one-time code is its only way in.
Route::get('/github/{code}', ShowConnectScriptController::class)
    ->where('code', '[0-9a-f]{12}')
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

// Git in an agent's container reaches GitHub here with the token of its run; the journal adds the login itself.
Route::match(['GET', 'POST'], '/git/github/{owner}/{repository}/{operation}', RelayGitController::class)
    ->where([
        'owner' => '[A-Za-z0-9_-]+',
        'repository' => '[A-Za-z0-9._-]+',
        'operation' => 'info/refs|git-upload-pack|git-receive-pack',
    ])
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware([ActAsGitCaller::class, 'throttle:120,1'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.git.relay');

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
Route::post(
    '/setup/github/repositories',
    CreateRepositoryImportSetupController::class,
)->name('setup.connect.github.repositories.store');
Route::post(
    '/setup/github/account/{integration}',
    ChooseGithubAccountSetupController::class,
)->name('setup.connect.github.account.choose');
Route::post('/actions/RenewConnectCodeCommand/{target}', RenewConnectCodeController::class)
    ->missing(static fn () => throw new NotFoundHttpException());
Route::post('/actions/DeleteIntegrationAccountCommand/{target}', DeleteIntegrationAccountController::class)
    ->missing(static fn () => throw new NotFoundHttpException());
