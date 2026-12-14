<?php

declare(strict_types=1);
use Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Http\Controllers\ShowCloneCredentialsController;
use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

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
Route::post('/setup/github/account', ConnectGithubTokenSetupController::class)->name('setup.connect.github.account.store');
Route::post('/setup/github/repositories', CreateRepositoryImportSetupController::class)->name('setup.connect.github.repositories.store');
