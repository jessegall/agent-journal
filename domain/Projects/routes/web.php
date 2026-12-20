<?php

declare(strict_types=1);

use App\Http\Middleware\SensitiveRoute;
use Domain\Projects\Http\Controllers\AddAgentProjectController;
use Domain\Projects\Http\Controllers\ApplyProjectTransferController;
use Domain\Projects\Http\Controllers\CancelLocalProjectSetupController;
use Domain\Projects\Http\Controllers\CompleteProjectTransferController;
use Domain\Projects\Http\Controllers\ConnectFolderSetupController;
use Domain\Projects\Http\Controllers\CreateNewProjectController;
use Domain\Projects\Http\Controllers\CreateProjectLinkController;
use Domain\Projects\Http\Controllers\CreateProjectTransferController;
use Domain\Projects\Http\Controllers\LinkProjectFolderController;
use Domain\Projects\Http\Controllers\ShowProjectLinkScriptController;
use Domain\Projects\Http\Controllers\ShowProjectTransferController;
use Domain\Projects\Http\Controllers\ShowProjectTransferFilesController;
use Domain\Projects\Http\Controllers\StartLocalProjectSetupController;
use Domain\Projects\Http\Controllers\SwitchProjectCheckoutController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::post('/setup/local', StartLocalProjectSetupController::class)->name('setup.connect.local.store');
Route::delete('/setup/local', CancelLocalProjectSetupController::class)->name('setup.connect.local.destroy');
Route::post('/setup/folder', ConnectFolderSetupController::class)->name('setup.connect.folder.store');
Route::post('/projects/new', CreateNewProjectController::class)->name('projects.new.store');
Route::post('/projects/{project}/link', CreateProjectLinkController::class)->name('projects.link');
Route::post('/projects/agents/{agent}', AddAgentProjectController::class)->name('projects.agents.store');
Route::post(
    '/projects/checkouts/{checkout}/switch',
    SwitchProjectCheckoutController::class,
)->name('projects.checkouts.switch');

// The link script runs in a folder of the user's machine with no session: the one-time code is its only way in.
Route::get('/link/{code}', ShowProjectLinkScriptController::class)
    ->where('code', '[0-9a-f]{12}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:30,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('projects.link-script');

Route::post('/projects/link', LinkProjectFolderController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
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
