<?php

declare(strict_types=1);

use Domain\Integrations\Http\Controllers\CreateRepositoryImportController;
use Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController;
use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::page('/integrations', IntegrationsIndexPage::class)->name('integrations.index');
Route::page('/integrations/{integration}', IntegrationShowPage::class)->name('integrations.show');
Route::post('/integrations/{integration}/imports', CreateRepositoryImportController::class)->name('integrations.imports.store');
Route::post('/integrations/{integration}/remove', DeleteIntegrationAccountController::class)->name('integrations.remove');

// The connect script runs on the user's own machine with no session: the one-time code is its only way in.
Route::get('/integrations/github/{code}.sh', ShowConnectScriptController::class)
    ->where('code', '[0-9a-f]{64}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:30,1')
    ->name('integrations.script');

Route::post('/integrations/github/connect', UpdateIntegrationAccountController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->name('integrations.connect');
