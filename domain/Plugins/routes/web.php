<?php

declare(strict_types=1);

use App\Http\Middleware\SensitiveRoute;
use Domain\Plugins\Http\Controllers\ApprovePluginReleaseController;
use Domain\Plugins\Http\Controllers\GiveFindingsController;
use Domain\Plugins\Http\Controllers\ReceiveFolderFilesController;
use Domain\Plugins\Http\Controllers\RefreshDashboardController;
use Domain\Plugins\Http\Controllers\RetryPluginCheckController;
use Domain\Plugins\Http\Controllers\StagePluginReleaseController;
use Domain\Plugins\Http\Controllers\StartPluginCheckController;
use Domain\Plugins\Http\Controllers\UpdateProjectPluginController;
use Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::post('/plugins', StagePluginReleaseController::class)->name('plugins.releases.store');
Route::post('/plugins/{plugin}/releases/{release}', ApprovePluginReleaseController::class)
    ->name('plugins.releases.approve');
Route::post('/plugins/{plugin}/projects/{project}/settings', UpdateProjectPluginSettingsController::class)
    ->name('plugins.projects.settings');
Route::post('/plugins/{plugin}/projects/{project}/update/{release}', UpdateProjectPluginController::class)
    ->name('plugins.projects.apply');
Route::post('/plugins/{plugin}/projects/{project}/checks', StartPluginCheckController::class)
    ->name('plugins.checks.store');
Route::post('/plugins/{plugin}/projects/{project}/dashboard', RefreshDashboardController::class)
    ->name('plugins.dashboards.store');
Route::post('/plugins/{plugin}/checks/{run}/retry', RetryPluginCheckController::class)->name('plugins.checks.retry');
Route::post('/plugins/{plugin}/checks/{run}/findings', GiveFindingsController::class)->name('plugins.findings.give');

// A machine that is to send the files of a linked folder sends them with the key of the process that does, and has
// no session.
Route::post('/plugins/{plugin}/checks/{run}/files', ReceiveFolderFilesController::class)
    ->where('run', '[0-9A-Za-z]{26}')
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:60,1,plugins-checks-files')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('plugins.checks.files');
