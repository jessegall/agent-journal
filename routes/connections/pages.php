<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Connections\CancelProjectExportAttemptController;
use App\Deprecated\Http\Controllers\Connections\ConfirmProjectExportAttemptController;
use App\Deprecated\Http\Controllers\Connections\ConnectProjectFolderController;
use App\Deprecated\Http\Controllers\Connections\FolderReportScriptController;
use App\Deprecated\Http\Controllers\Connections\FolderReportStatusController;
use App\Deprecated\Http\Controllers\Connections\GithubRepositoriesController;
use App\Deprecated\Http\Controllers\Connections\GiveProjectToAgentController;
use App\Deprecated\Http\Controllers\Connections\IssueProjectExportAttemptController;
use App\Deprecated\Http\Controllers\Connections\ProjectsController;
use App\Deprecated\Http\Controllers\Connections\ReattachProjectFolderController;
use App\Deprecated\Http\Controllers\Connections\RecordProjectExportPathController;
use App\Deprecated\Http\Controllers\Connections\RemoveProjectController;
use App\Deprecated\Http\Controllers\Connections\RemoveProjectWorktreeController;
use App\Deprecated\Http\Controllers\Connections\TakeProjectFromAgentController;
use App\Deprecated\Http\Controllers\Terminal\RegisterTerminalSessionController;
use App\Deprecated\Http\Controllers\Terminal\TerminalBundleController;
use App\Deprecated\Http\Controllers\Terminal\TerminalBundleVersionController;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Middleware\Terminal\AuthenticateHostMachineFolder;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use App\Deprecated\Projects\Models\Project;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('connections/projects', [ProjectsController::class, 'index'])
        ->name('connections.projects')
        ->middleware('can:create,'.Project::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('connections/projects/github-repositories', GithubRepositoriesController::class)
        ->name('connections.projects.github-repositories')
        ->middleware('can:create,'.Project::class);
    Route::get('connections/projects/{project}', [ProjectsController::class, 'project'])
        ->name('connections.project')
        ->whereUlid('project')
        ->middleware('can:create,'.Project::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('connections/projects/folder-attempts', IssueProjectExportAttemptController::class)
        ->name('connections.projects.folder-attempts')
        ->middleware(['can:create,'.Project::class, 'throttle:10,1']);
    Route::post('connections/projects/folder-attempts/{attempt}/confirm', ConfirmProjectExportAttemptController::class)
        ->name('connections.projects.folder-attempts.confirm')
        ->middleware('can:create,'.Project::class);
    Route::post('connections/projects/folder-attempts/{attempt}/cancel', CancelProjectExportAttemptController::class)
        ->name('connections.projects.folder-attempts.cancel')
        ->middleware('can:create,'.Project::class);
    Route::post('connections/projects/connect', ConnectProjectFolderController::class)
        ->name('connections.projects.connect')
        ->middleware('can:create,'.Project::class);
    Route::post('connections/projects/{project}/agents/{agent}/choose', GiveProjectToAgentController::class)
        ->name('connections.projects.agents.choose')
        ->middleware('can:create,'.Project::class);
    Route::post('connections/projects/{project}/agents/{agent}/leave', TakeProjectFromAgentController::class)
        ->whereUlid(['project', 'agent'])
        ->name('connections.projects.agents.leave')
        ->middleware('can:create,'.Project::class);
    Route::delete('connections/projects/{project}', RemoveProjectController::class)
        ->name('connections.projects.remove')
        ->middleware('can:create,'.Project::class);
    Route::post('connections/projects/{project}/reattach', ReattachProjectFolderController::class)
        ->name('connections.projects.reattach')
        ->middleware('can:create,'.Project::class);
    Route::delete('connections/projects/{project}/worktrees/{tree}', RemoveProjectWorktreeController::class)
        ->name('connections.worktrees.remove')
        ->middleware('can:create,'.Project::class);
});

// A folder's one line fetches its script by its one-time code, the only name it is served under.
Route::get('{code}.sh', FolderReportScriptController::class)
    ->where('code', OneTimeCode::PATTERN)
    ->name('connections.projects.folder-script')
    ->middleware('throttle:30,1');

// A folder's script reports with its one-time code alone: no session, cookie or CSRF token, and a tight limit.
Route::post('connections/projects/folder-reports', RecordProjectExportPathController::class)
    ->name('connections.projects.folder-reports')
    ->middleware('throttle:20,1');

Route::get('connections/projects/folder-report-status', FolderReportStatusController::class)
    ->name('connections.projects.folder-report-status')
    ->middleware('throttle:60,1,folder-report-status');

// A linked folder's stub asks which launcher bundle is served and downloads it, signed in with the folder's key.
Route::middleware([AuthenticateHostMachineFolder::class, 'throttle:60,1,terminal-bundle'])->group(function (): void {
    Route::get('terminal/bundle', TerminalBundleVersionController::class)->name('terminal.bundle');
    Route::get('terminal/bundle/{digest}', TerminalBundleController::class)
        ->where('digest', '[0-9a-f]{64}')
        ->name('terminal.bundle-content');
});

// A linked folder's launcher registers each new terminal session, signed in with the folder's key.
Route::post('terminal/sessions', RegisterTerminalSessionController::class)
    ->name('terminal.sessions')
    ->middleware([AuthenticateHostMachineFolder::class, 'throttle:30,1,terminal-sessions']);
