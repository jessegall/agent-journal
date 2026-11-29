<?php

declare(strict_types=1);

use App\Http\Controllers\Agents\ApproveAgentDispatchController;
use App\Http\Controllers\Agents\AssignAgentProjectController;
use App\Http\Controllers\Agents\CancelSessionStartController;
use App\Http\Controllers\Agents\ChangeAgentEffortController;
use App\Http\Controllers\Agents\ChangeAgentModelController;
use App\Http\Controllers\Agents\CheckStartStatusController;
use App\Http\Controllers\Agents\ContinueStartController;
use App\Http\Controllers\Agents\CreateMainAgentController;
use App\Http\Controllers\Agents\DismissSessionStartOutcomeController;
use App\Http\Controllers\Agents\InterruptAgentController;
use App\Http\Controllers\Agents\RecheckDriverSwitchController;
use App\Http\Controllers\Agents\RefuseAgentDispatchController;
use App\Http\Controllers\Agents\RetireAgentController;
use App\Http\Controllers\Agents\RetryDriverSwitchController;
use App\Http\Controllers\Agents\StartAgentController;
use App\Http\Controllers\Agents\StopAgentController;
use App\Http\Controllers\Agents\UnassignAgentProjectController;
use App\Http\Controllers\Api\RecordHeartbeatController;
use App\Support\ApiRegistrar;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Route;

Route::post('/agents/retire', RetireAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->name('agents.retire');

Route::post('/agents/main', CreateMainAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->name('agents.create-main');

Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('/agents/dispatches/{dispatch}')
    ->name('agents.dispatch.')
    ->whereUlid('dispatch')
    ->group(function (): void {
        Route::post('/approve', ApproveAgentDispatchController::class)->name('approve');
        Route::post('/refuse', RefuseAgentDispatchController::class)->name('refuse');
    });

Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('/agents/{agent}/project')
    ->name('agents.project.')
    ->whereUlid('agent')
    ->group(function (): void {
        Route::post('/', AssignAgentProjectController::class)->name('assign');
        Route::post('/unassign', UnassignAgentProjectController::class)->name('unassign');
    });

Route::post('/agents/{agent}/model', ChangeAgentModelController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid('agent')
    ->name('agents.model');

Route::post('/agents/{agent}/effort', ChangeAgentEffortController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid('agent')
    ->name('agents.effort');

Route::post('/agents/{agent}/start', StartAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->name('agents.start');

Route::post('/agents/{agent}/stop', StopAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid('agent')
    ->name('agents.stop');

Route::post('/agents/{agent}/interrupt', InterruptAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid('agent')
    ->name('agents.interrupt');

Route::post('/agents/{agent}/start-outcome/dismiss', DismissSessionStartOutcomeController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid('agent')
    ->name('agents.start-outcome.dismiss');

Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('/agents/switches/{switch}')
    ->name('agents.switch.')
    ->whereUlid('switch')
    ->group(function (): void {
        Route::post('/retry', RetryDriverSwitchController::class)->name('retry');
        Route::post('/recheck', RecheckDriverSwitchController::class)->name('recheck');
    });

Route::post('/agents/{agent}/sessions/{session}/cancel-start', CancelSessionStartController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid(['agent', 'session'])
    ->name('agents.cancel-start');

Route::post('/agents/{agent}/sessions/{session}/check-start', CheckStartStatusController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid(['agent', 'session'])
    ->name('agents.check-start');

Route::post('/agents/sessions/{session}/continue', ContinueStartController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->name('agents.continue');

Route::middleware('journal.agent')
    ->prefix('agent')
    ->name('agents.agent.')
    ->group(function (): void {
        $calls = Container::getInstance()->make(ApiRegistrar::class);
        $calls->register(App\Http\Controllers\Api\RetireAgentController::class)->name('retire');
        $calls->register(RecordHeartbeatController::class)->name('heartbeat');
    });
