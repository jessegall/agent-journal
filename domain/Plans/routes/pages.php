<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPageCatalogue;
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
    Route::get('plans', [PlansController::class, 'index'])
        ->name('plans.list')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('plans/{plan}/tasks/{task}', [PlansController::class, 'task'])
        ->name('plans.plan-task')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('plans/{plan}', [PlansController::class, 'plan'])
        ->name('plans.plan')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    // Each tab has its own address: the Tasks tab is the plan's own, and a task chosen in the graph has one too.
    Route::get('plans/{plan}/graph', [PlansController::class, 'graph'])
        ->name('plans.plan-graph')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('plans/{plan}/graph/{node}', [PlansController::class, 'graph'])
        ->name('plans.plan-graph-node')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('plans/{plan}/phases/{phase}', [PlansController::class, 'phase'])
        ->name('plans.phase')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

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
