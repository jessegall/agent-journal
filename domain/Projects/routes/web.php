<?php

declare(strict_types=1);

use App\Http\Middleware\RecordSetupStep;
use Domain\Projects\Http\Controllers\ConnectFolderSetupController;
use Domain\Projects\Http\Controllers\CreateProjectController;
use Domain\Projects\Http\Controllers\CreateProjectLinkController;
use Domain\Projects\Http\Controllers\DeleteProjectController;
use Domain\Projects\Http\Controllers\ShowProjectLinkScriptController;
use Domain\Projects\Http\Controllers\StartLocalProjectSetupController;
use Domain\Projects\Http\Controllers\UpdateProjectLinkController;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\FolderSetupPage;
use Domain\Projects\Http\Pages\Setups\LocalProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\ProjectsConnectedSetupPage;
use Domain\Projects\Http\Pages\Setups\ReadySetupPage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::page('/setup/connect', ConnectProjectSetupPage::class)->middleware(RecordSetupStep::class.':welcome,1')->name('setup.connect');
Route::post('/setup/local', StartLocalProjectSetupController::class)->name('setup.local.store');
Route::page('/setup/folder', FolderSetupPage::class)->middleware(RecordSetupStep::class.':welcome,2')->name('setup.folder');
Route::post('/setup/folder', ConnectFolderSetupController::class)->name('setup.folder.store');
Route::page('/setup/local', LocalProjectSetupPage::class)->middleware(RecordSetupStep::class.':welcome,2')->name('setup.local');
Route::page('/setup/connected', ProjectsConnectedSetupPage::class)->middleware(RecordSetupStep::class.':welcome,3')->name('setup.connected');
Route::page('/setup/ready', ReadySetupPage::class)->name('setup.ready');
Route::page('/projects', ProjectsIndexPage::class)->name('projects.index');
Route::page('/projects/{project}', ProjectShowPage::class)->name('projects.show');
Route::post('/projects', CreateProjectController::class)->name('projects.store');
Route::delete('/projects/{project}', DeleteProjectController::class)->name('projects.delete');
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
