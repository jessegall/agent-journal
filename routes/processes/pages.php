<?php

declare(strict_types=1);

use App\Http\Controllers\ApproveBundlePageController;
use App\Http\Controllers\ApproveProposalPageController;
use App\Http\Controllers\ApproveSamplePageController;
use App\Http\Controllers\CleanRunPageController;
use App\Http\Controllers\Pages\ProcessRunsController;
use App\Http\Controllers\Pages\ShellRequestsController;
use App\Http\Controllers\RefuseProposalPageController;
use App\Http\Controllers\RestoreRulePageController;
use App\Http\Controllers\RetireRulePageController;
use App\Http\Controllers\StopRunPageController;
use App\Http\Controllers\VerifyRestoredOutputPageController;
use App\Http\Navigation\DeclaredPageCatalogue;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('processes', [ShellRequestsController::class, 'index'])
        ->name('processes.shell-requests')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('processes/requests/{request}', [ShellRequestsController::class, 'show'])
        ->name('processes.shell-request')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('processes/runs', [ProcessRunsController::class, 'runs'])
        ->name('processes.runs')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('processes/runs/{run}', [ProcessRunsController::class, 'run'])
        ->name('processes.run')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('processes/runs/{run}/outcome', [ProcessRunsController::class, 'outcome'])
        ->name('processes.run-outcome')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('processes/bundles/approval', ApproveBundlePageController::class)
        ->name('processes.approve-rule-bundle');
    Route::post('processes/requests/{request}/sample-approval', ApproveSamplePageController::class)
        ->name('processes.approve-sample');
    Route::post('processes/proposals/{proposal}/approval', ApproveProposalPageController::class)
        ->name('processes.approve-proposal');
    Route::post('processes/proposals/{proposal}/rejection', RefuseProposalPageController::class)
        ->name('processes.refuse-proposal');
    Route::post('processes/rules/{rule}/retirement', RetireRulePageController::class)
        ->name('processes.retire-rule');
    Route::post('processes/rules/{rule}/restoration', RestoreRulePageController::class)
        ->name('processes.restore-rule');
    Route::post('processes/runs/{run}/stop', StopRunPageController::class)
        ->name('processes.stop-run');
    Route::post('processes/runs/{run}/clean', CleanRunPageController::class)
        ->name('processes.clean-run');
    Route::post('processes/runs/{run}/restored-output-check', VerifyRestoredOutputPageController::class)
        ->name('processes.verify-restored-output');
});
