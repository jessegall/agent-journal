<?php

declare(strict_types=1);

use App\Http\Middleware\ActAsDriverRun;
use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use Domain\Projects\Http\Controllers\AddAgentProjectController;
use Domain\Projects\Http\Controllers\AllowFolderAgentsController;
use Domain\Projects\Http\Controllers\ApplyProjectTransferController;
use Domain\Projects\Http\Controllers\CancelLocalProjectSetupController;
use Domain\Projects\Http\Controllers\CompleteProjectTransferController;
use Domain\Projects\Http\Controllers\CreateNewProjectController;
use Domain\Projects\Http\Controllers\CreateProjectLinkController;
use Domain\Projects\Http\Controllers\CreateProjectTransferController;
use Domain\Projects\Http\Controllers\EndFolderWorkController;
use Domain\Projects\Http\Controllers\FinishBundleUploadController;
use Domain\Projects\Http\Controllers\FinishProjectSetupController;
use Domain\Projects\Http\Controllers\KeepFolderWorkOutputController;
use Domain\Projects\Http\Controllers\LinkProjectFolderController;
use Domain\Projects\Http\Controllers\OpenProjectChatController;
use Domain\Projects\Http\Controllers\PublishProjectBundleController;
use Domain\Projects\Http\Controllers\ReadBundlePartController;
use Domain\Projects\Http\Controllers\ShowProjectTransferController;
use Domain\Projects\Http\Controllers\ShowProjectTransferFilesController;
use Domain\Projects\Http\Controllers\StartLocalProjectSetupController;
use Domain\Projects\Http\Controllers\StartProjectDockerController;
use Domain\Projects\Http\Controllers\StopFolderAgentsController;
use Domain\Projects\Http\Controllers\SwitchProjectCheckoutController;
use Domain\Projects\Http\Controllers\TakeBundleWorkController;
use Domain\Projects\Http\Controllers\TakeFolderFilesKeyController;
use Domain\Projects\Http\Controllers\TakeFolderWorkController;
use Domain\Projects\Http\Controllers\UploadBundlePartController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::prefix('/projects/bundles')
    ->middleware([ActAsDriverRun::class, 'cache.headers:no_store'])
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->group(function (): void {
        Route::get('/work', TakeBundleWorkController::class)->name('projects.bundles.work');

        Route::get('/{project}/{bundle}/parts/{part}', ReadBundlePartController::class)
            ->whereNumber('part')->name('projects.bundles.parts.show');

        Route::post('/{project}/{bundle}/parts/{part}', UploadBundlePartController::class)
            ->whereNumber('part')->name('projects.bundles.parts.store');

        Route::post('/{project}/{bundle}/finish', FinishBundleUploadController::class)->name('projects.bundles.finish');
        Route::post('/{project}/{bundle}/published', PublishProjectBundleController::class)->name('projects.bundles.published');
    });

// The container of an agent asks this at its first Docker command, also one of a process that goes on after the turn.
Route::post('/projects/docker', StartProjectDockerController::class)
    ->middleware([ActAsDriverRun::ALSO_ENDED, 'throttle:60,1,projects-docker'])
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->name('projects.docker');

Route::get('/setup/finish', FinishProjectSetupController::class)->name('setup.finish');
Route::get('/projects/{project}/new-chat', OpenProjectChatController::class)->name('projects.new_chat');
Route::post('/setup/local', StartLocalProjectSetupController::class)->name('setup.connect.local.store');
Route::delete('/setup/local', CancelLocalProjectSetupController::class)->name('setup.connect.local.destroy');
Route::post('/projects/new', CreateNewProjectController::class)->name('projects.new.store');
Route::post('/projects/{project}/link', CreateProjectLinkController::class)->name('projects.link');
Route::post('/projects/agents/{agent}', AddAgentProjectController::class)->name('projects.agents.store');
Route::post(
    '/projects/checkouts/{checkout}/switch',
    SwitchProjectCheckoutController::class,
)->name('projects.checkouts.switch');

// The link script runs in a folder of the user's machine with no session: the one-time code is its only way in.
Route::post('/projects/link', LinkProjectFolderController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,projects-link-folder')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('projects.link-folder');

// A linked computer's script asks with its folder's key as its bearer value and no session.
Route::post('/projects/transfers', CreateProjectTransferController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,projects-transfers-store')
    ->name('projects.transfers.store');

Route::get('/projects/transfers/{transfer}', ShowProjectTransferController::class)
    ->whereUlid('transfer')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:120,1,projects-transfers-show')
    ->name('projects.transfers.show');

Route::post('/projects/transfers/{transfer}/files', ApplyProjectTransferController::class)
    ->whereUlid('transfer')
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,projects-transfers-files')
    ->name('projects.transfers.files');

Route::get('/projects/transfers/{transfer}/files', ShowProjectTransferFilesController::class)
    ->whereUlid('transfer')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:20,1,projects-transfers-download')
    ->name('projects.transfers.download');

Route::post('/projects/transfers/{transfer}/done', CompleteProjectTransferController::class)
    ->whereUlid('transfer')
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,projects-transfers-done')
    ->name('projects.transfers.done');

// The machine of a linked folder gets a key for the work of agents with the folder's own key, once its user allowed it.
Route::post('/projects/link/agents', AllowFolderAgentsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,projects-link-agents-store')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('projects.link-agents.store');

Route::post('/projects/link/agents/end', StopFolderAgentsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,projects-link-agents-end')
    ->name('projects.link-agents.end');

// The program that reads a linked folder gets its key with the folder's own, so no command ever shows it.
Route::post('/projects/link/files', TakeFolderFilesKeyController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,projects-link-files')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('projects.link-files');

// The machine asks every two seconds and reports every second while a command runs, for each of its folders.
Route::post('/folder-work/next', TakeFolderWorkController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:1200,1,folder-work-next')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('folder-work.next');

Route::post('/folder-work/{work}/output', KeepFolderWorkOutputController::class)
    ->whereUlid('work')
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:1200,1,folder-work-output')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('folder-work.output');

Route::post('/folder-work/{work}/end', EndFolderWorkController::class)
    ->whereUlid('work')
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:1200,1,folder-work-end')
    ->name('folder-work.end');
