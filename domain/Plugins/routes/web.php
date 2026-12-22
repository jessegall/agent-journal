<?php

declare(strict_types=1);

use Domain\Plugins\Http\Controllers\ApprovePluginReleaseController;
use Domain\Plugins\Http\Controllers\RetryPluginCheckController;
use Domain\Plugins\Http\Controllers\StagePluginReleaseController;
use Domain\Plugins\Http\Controllers\StartPluginCheckController;
use Domain\Plugins\Http\Controllers\UpdateProjectPluginController;
use Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController;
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
Route::post('/plugins/{plugin}/checks/{run}/retry', RetryPluginCheckController::class)->name('plugins.checks.retry');
