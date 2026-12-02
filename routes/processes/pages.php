<?php

declare(strict_types=1);

use App\Http\Controllers\ApproveBundlePageController;
use App\Http\Controllers\ApproveProposalPageController;
use App\Http\Controllers\ApproveSamplePageController;
use App\Http\Controllers\CleanRunPageController;
use App\Http\Controllers\Pages\CommandRequestsController;
use App\Http\Controllers\Pages\ProcessRunsController;
use App\Http\Controllers\RefuseProposalPageController;
use App\Http\Controllers\RestoreRulePageController;
use App\Http\Controllers\RetireRulePageController;
use App\Http\Controllers\StopRunPageController;
use App\Http\Controllers\VerifyRestoredOutputPageController;
use App\Http\Navigation\DeclaredPages;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('processes', [CommandRequestsController::class, 'index'])
        ->name('processes.command-requests')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('processes/requests/{request}', [CommandRequestsController::class, 'show'])
        ->name('processes.command-request')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('processes/runs', [ProcessRunsController::class, 'runs'])
        ->name('processes.runs')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('processes/runs/{run}', [ProcessRunsController::class, 'run'])
        ->name('processes.run')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('processes/runs/{run}/outcome', [ProcessRunsController::class, 'outcome'])
        ->name('processes.run-outcome')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('processes/bundles/approval', ApproveBundlePageController::class)
        ->name('processes.approve-rule-bundle');
    Route::post('processes/requests/{request}/sample-approval', ApproveSamplePageController::class)
        ->name('processes.approve-sample');
    Route::post('processes/proposals/{proposal}/approval', ApproveProposalPageController::class)
        ->name('processes.approve-proposal');
    Route::post('processes/proposals/{proposal}/rejection', RefuseProposalPageController::class)
        ->name('processes.reject-proposal');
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
