<?php

declare(strict_types=1);

use App\Http\Middleware\RecordSetupStep;
use Domain\Projects\Http\Controllers\ApplyProjectTransferController;
use Domain\Projects\Http\Controllers\CompleteProjectTransferController;
use Domain\Projects\Http\Controllers\ConnectFolderSetupController;
use Domain\Projects\Http\Controllers\CreateProjectLinkController;
use Domain\Projects\Http\Controllers\CreateProjectTransferController;
use Domain\Projects\Http\Controllers\ShowProjectLinkScriptController;
use Domain\Projects\Http\Controllers\ShowProjectLinkStatusController;
use Domain\Projects\Http\Controllers\ShowProjectTransferController;
use Domain\Projects\Http\Controllers\ShowProjectTransferFilesController;
use Domain\Projects\Http\Controllers\StartLocalProjectSetupController;
use Domain\Projects\Http\Controllers\SwitchProjectCheckoutController;
use Domain\Projects\Http\Controllers\UpdateProjectLinkController;
use Domain\Projects\Http\Pages\DeletedProjectsPage;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\FolderSetupPage;
use Domain\Projects\Http\Pages\Setups\LocalProjectSetupPage;
use Domain\Projects\Http\Pages\Setups\ProjectsConnectedSetupPage;
use Domain\Projects\Http\Pages\Setups\ReadySetupPage;
use Domain\Projects\Http\Pages\UnusedFilesPage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::page('/setup/connect', ConnectProjectSetupPage::class)->middleware(RecordSetupStep::class)->name('setup.connect');
Route::post('/setup/local', StartLocalProjectSetupController::class)->name('setup.connect.local.store');
Route::page('/setup/folder', FolderSetupPage::class)->middleware(RecordSetupStep::class)->name('setup.connect.folder');
Route::post('/setup/folder', ConnectFolderSetupController::class)->name('setup.connect.folder.store');
Route::page('/setup/local', LocalProjectSetupPage::class)->middleware(RecordSetupStep::class)->name('setup.connect.local');
Route::page('/setup/connected', ProjectsConnectedSetupPage::class)->middleware(RecordSetupStep::class)->name('setup.connected');
Route::page('/setup/ready', ReadySetupPage::class)->name('setup.ready');
Route::page('/projects', ProjectsIndexPage::class)->name('projects.index');
Route::page('/projects/unused-files', UnusedFilesPage::class)->name('projects.unused-files');
Route::page('/projects/deleted', DeletedProjectsPage::class)->name('projects.deleted');
Route::page('/projects/{project}', ProjectShowPage::class)->name('projects.show');
Route::post('/projects/{project}/link', CreateProjectLinkController::class)->name('projects.link');
Route::post('/projects/checkouts/{checkout}/switch', SwitchProjectCheckoutController::class)->name('projects.checkouts.switch');

// The link script runs in a folder of the user's machine with no session: the one-time code is its only way in.
Route::get('/projects/link/{code}.sh', ShowProjectLinkScriptController::class)
    ->where('code', '[0-9a-f]{64}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:30,1')
    ->name('projects.link-script');

Route::get('/projects/link/{code}/status', ShowProjectLinkStatusController::class)
    ->where('code', '[0-9a-f]{64}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:120,1')
    ->name('projects.link-status');

Route::post('/projects/link', UpdateProjectLinkController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->name('projects.link-folder');

// A linked computer's script asks with its folder's key as its bearer value and no session.
Route::post('/projects/transfers', CreateProjectTransferController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->name('projects.transfers.store');

Route::get('/projects/transfers/{transfer}', ShowProjectTransferController::class)
    ->where('transfer', '[0-9A-Za-z]{26}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:120,1')
    ->name('projects.transfers.show');

Route::post('/projects/transfers/{transfer}/files', ApplyProjectTransferController::class)
    ->where('transfer', '[0-9A-Za-z]{26}')
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->name('projects.transfers.files');

Route::get('/projects/transfers/{transfer}/files', ShowProjectTransferFilesController::class)
    ->where('transfer', '[0-9A-Za-z]{26}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:20,1')
    ->name('projects.transfers.download');

Route::post('/projects/transfers/{transfer}/done', CompleteProjectTransferController::class)
    ->where('transfer', '[0-9A-Za-z]{26}')
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->name('projects.transfers.done');
