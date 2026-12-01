<?php

declare(strict_types=1);

use App\Http\Controllers\Agents\RetireAgentController;
use App\Http\Controllers\Api\RecordHeartbeatController;
use App\Support\ApiRegistrar;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Route;

Route::post('/agents/retire', RetireAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->name('agents.retire');


Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('/agents/dispatches/{dispatch}')
    ->name('agents.dispatch.')
    ->whereUlid('dispatch')
    ->group(function (): void {
    });

Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('/agents/{agent}/project')
    ->name('agents.project.')
    ->whereUlid('agent')
    ->group(function (): void {
    });







Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('/agents/switches/{switch}')
    ->name('agents.switch.')
    ->whereUlid('switch')
    ->group(function (): void {
    });




Route::middleware('journal.agent')
    ->prefix('agent')
    ->name('agents.agent.')
    ->group(function (): void {
        $calls = Container::getInstance()->make(ApiRegistrar::class);
        $calls->register(App\Http\Controllers\Api\RetireAgentController::class)->name('retire');
        $calls->register(RecordHeartbeatController::class)->name('heartbeat');
    });
