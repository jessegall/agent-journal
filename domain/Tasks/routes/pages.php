<?php

declare(strict_types=1);

use App\Http\Accounts\AccountOwnerCheck;
use App\Http\Navigation\DeclaredPageCatalogue;
use Domain\Tasks\Http\Controllers\AddTaskDependencyPageController;
use Domain\Tasks\Http\Controllers\AgentTasksController;
use Domain\Tasks\Http\Controllers\BlockTaskPageController;
use Domain\Tasks\Http\Controllers\CancelTaskPageController;
use Domain\Tasks\Http\Controllers\CreateTaskPageController;
use Domain\Tasks\Http\Controllers\FinishTaskPageController;
use Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController;
use Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController;
use Domain\Tasks\Http\Controllers\StartTaskPageController;
use Domain\Tasks\Http\Controllers\TasksController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Tasks'])->group(function (): void {
    Route::get('tasks', [TasksController::class, 'index'])
        ->name('tasks.list')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('tasks/{task}', [TasksController::class, 'waits'])
        ->name('tasks.task')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    // Each tab of a task is a page of its own, and a search opens the Brief at an excerpt or the Logs at a line.
    Route::get('tasks/{task}/logs', [TasksController::class, 'logs'])
        ->name('tasks.logs')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('tasks/{task}/proofs', [TasksController::class, 'proofs'])
        ->name('tasks.proofs')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('tasks/{task}/comments', [TasksController::class, 'comments'])
        ->name('tasks.comments')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('tasks/{task}/brief', [TasksController::class, 'brief'])
        ->name('tasks.brief')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('tasks/{task}/brief/{excerpt}', [TasksController::class, 'briefExcerpt'])
        ->name('tasks.task-excerpt')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('tasks/{task}/logs/{entry}', [TasksController::class, 'logs'])
        ->name('tasks.task-entry')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::post('tasks/create', CreateTaskPageController::class)
        ->name('tasks.create-task');

    Route::post('tasks/{task}/start', StartTaskPageController::class)
        ->name('tasks.start');

    Route::post('tasks/{task}/block', BlockTaskPageController::class)
        ->name('tasks.block');

    Route::post('tasks/{task}/cancel', CancelTaskPageController::class)
        ->name('tasks.cancel');

    Route::post('tasks/{task}/finish', FinishTaskPageController::class)
        ->name('tasks.finish');

    Route::post('tasks/{task}/waits', AddTaskDependencyPageController::class)
        ->name('tasks.add-wait');

    Route::post('tasks/{task}/waits/remove', RemoveTaskDependencyPageController::class)
        ->name('tasks.remove-wait');

    Route::post('tasks/{task}/waits/skip', SkipTaskDependencyPageController::class)
        ->name('tasks.skip-wait');
});

// An agent's Tasks tab, a page of the agent's own that this domain adds.
Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Tasks', 'journal.check:'.AccountOwnerCheck::class])
    ->group(function (): void {
        Route::get('/agents/{agent}/tasks', AgentTasksController::class)
            ->whereUlid('agent')
            ->name('agents.tasks')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    });
