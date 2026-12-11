<?php

declare(strict_types=1);

use Domain\Projects\Http\Controllers\CreateProjectController;
use Domain\Projects\Http\Controllers\CreateProjectLinkController;
use Domain\Projects\Http\Controllers\ShowProjectLinkScriptController;
use Domain\Projects\Http\Controllers\UpdateProjectLinkController;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::page('/projects', ProjectsIndexPage::class)->name('projects.index');
Route::page('/projects/{project}', ProjectShowPage::class)->name('projects.show');
Route::post('/projects', CreateProjectController::class)->name('projects.store');
Route::post('/projects/{project}/link', CreateProjectLinkController::class)->name('projects.link');

// The link script runs in a folder of the user's machine with no session: the one-time code is its only way in.
Route::get('/projects/link/{code}.sh', ShowProjectLinkScriptController::class)
    ->where('code', '[0-9a-f]{64}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:30,1')
    ->name('projects.link-script');

Route::post('/projects/link', UpdateProjectLinkController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->name('projects.link-folder');
