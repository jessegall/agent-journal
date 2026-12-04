<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPages;
use Domain\Plans\Http\Controllers\ApplyPlanGraphPageController;
use Domain\Plans\Http\Controllers\ApprovePlanReviewPageController;
use Domain\Plans\Http\Controllers\AssignPlanWorkPageController;
use Domain\Plans\Http\Controllers\CancelPlanPageController;
use Domain\Plans\Http\Controllers\CancelPlanReviewPageController;
use Domain\Plans\Http\Controllers\CreatePlanPageController;
use Domain\Plans\Http\Controllers\FinishPlanPageController;
use Domain\Plans\Http\Controllers\PlansController;
use Domain\Plans\Http\Controllers\ReassignPlanWorkPageController;
use Domain\Plans\Http\Controllers\RequestPlanChangesPageController;
use Domain\Plans\Http\Controllers\RequestPlanReviewPageController;
use Domain\Plans\Http\Controllers\StartPlanController;
use Domain\Plans\Http\Controllers\SuggestPlanGraphPageController;
use Domain\Plans\Http\Controllers\UndoPlanGraphPageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Plans'])->group(function (): void {
    Route::get('plans', PlansController::class)
        ->name('plans.list')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('plans/{plan}/tasks/{task}', PlansController::class)
        ->name('plans.plan-task')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('plans/{plan}', PlansController::class)
        ->name('plans.plan')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    // The Graph tab and a task chosen in it have their own addresses; the Tasks tab is the plan's own.
    Route::get('plans/{plan}/graph', PlansController::class)
        ->name('plans.plan-graph')
        ->defaults('tab', 'graph')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('plans/{plan}/graph/{node}', PlansController::class)
        ->name('plans.plan-graph-node')
        ->defaults('tab', 'graph')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('plans/{plan}/phases/{phase}', PlansController::class)
        ->name('plans.phase')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::post('plans/{plan}/start', StartPlanController::class)
        ->name('plans.start');

    Route::post('plans/create', CreatePlanPageController::class)
        ->name('plans.create-plan');

    Route::post('plans/{plan}/cancel', CancelPlanPageController::class)
        ->name('plans.cancel-plan');

    Route::post('plans/{plan}/graph/suggest', SuggestPlanGraphPageController::class)
        ->name('plans.suggest-waits');

    Route::post('plans/{plan}/graph/apply', ApplyPlanGraphPageController::class)
        ->name('plans.apply-waits');

    Route::post('plans/{plan}/graph/undo', UndoPlanGraphPageController::class)
        ->name('plans.undo-waits');

    Route::post('plans/{plan}/work', AssignPlanWorkPageController::class)
        ->name('plans.assign-work');

    Route::post('plans/{plan}/work/reassign', ReassignPlanWorkPageController::class)
        ->name('plans.reassign-work');

    Route::post('plans/{plan}/finish', FinishPlanPageController::class)
        ->name('plans.finish-plan');

    Route::post('plans/{plan}/review', RequestPlanReviewPageController::class)
        ->name('plans.request-review');

    Route::post('plans/{plan}/review/withdraw', CancelPlanReviewPageController::class)
        ->name('plans.cancel-review');

    Route::post('plans/{plan}/review/approve', ApprovePlanReviewPageController::class)
        ->name('plans.approve-review');

    Route::post('plans/{plan}/review/changes', RequestPlanChangesPageController::class)
        ->name('plans.request-changes');
});
