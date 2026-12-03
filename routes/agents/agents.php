<?php

declare(strict_types=1);

use App\Http\Controllers\Agents\ChangeAgentEffortController;
use App\Http\Controllers\Agents\ChangeAgentModelController;
use App\Http\Controllers\Agents\RetireAgentController;
use App\Http\Controllers\Agents\StopAgentController;
use App\Http\Controllers\Agents\SwitchAgentController;
use Illuminate\Support\Facades\Route;

Route::post('/agents/retire', RetireAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->name('agents.retire');

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::post('/agents/{agent}/stop', StopAgentController::class)->whereUlid('agent')->name('agents.stop');
    Route::post('/agents/{agent}/model', ChangeAgentModelController::class)->whereUlid('agent')->name('agents.model');
    Route::post('/agents/{agent}/effort', ChangeAgentEffortController::class)->whereUlid('agent')->name('agents.effort');
    Route::post('/agents/{agent}/switch', SwitchAgentController::class)->whereUlid('agent')->name('agents.switch');
});
