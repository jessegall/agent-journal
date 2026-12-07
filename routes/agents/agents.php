<?php

declare(strict_types=1);

use App\Http\Accounts\AccountOwnerCheck;
use App\Http\Controllers\Agents\AgentsController;
use App\Http\Controllers\Agents\ChangeAgentEffortController;
use App\Http\Controllers\Agents\ChangeAgentModelController;
use App\Http\Controllers\Agents\ChooseNextSessionOptionsController;
use App\Http\Controllers\Agents\DeleteAgentController;
use App\Http\Controllers\Agents\ReleaseStopHoldController;
use App\Http\Controllers\Agents\RenameAgentController;
use App\Http\Controllers\Agents\RetireAgentController;
use App\Http\Controllers\Agents\StopAgentController;
use App\Http\Controllers\Agents\SwitchAgentController;
use App\Http\Navigation\DeclaredPageCatalogue;
use Illuminate\Support\Facades\Route;

Route::post('/agents/retire', RetireAgentController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->name('agents.retire');

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('/agents', [AgentsController::class, 'index'])
        ->name('agents.list')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    // Each tab of an agent's page is a page of its own at its own address; General is the agent's own.
    Route::get('/agents/{agent}', [AgentsController::class, 'general'])
        ->whereUlid('agent')
        ->name('agents.agent')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('/agents/{agent}/sessions', [AgentsController::class, 'sessions'])
        ->whereUlid('agent')
        ->name('agents.sessions')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('/agents/{agent}/subagents', [AgentsController::class, 'subagents'])
        ->whereUlid('agent')
        ->name('agents.subagents')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('/agents/{agent}/delete', DeleteAgentController::class)
        ->whereUlid('agent')
        ->name('agents.delete')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('/agents/{agent}/rename', RenameAgentController::class)->whereUlid('agent')->name('agents.rename');
    Route::post('/agents/{agent}/stop', StopAgentController::class)->whereUlid('agent')->name('agents.stop');
    Route::post('/agents/{agent}/model', ChangeAgentModelController::class)->whereUlid('agent')->name('agents.model');
    Route::post('/agents/{agent}/effort', ChangeAgentEffortController::class)->whereUlid('agent')->name('agents.effort');
    Route::post('/agents/{agent}/switch', SwitchAgentController::class)->whereUlid('agent')->name('agents.switch');
    Route::post('/agents/{agent}/next-start', ChooseNextSessionOptionsController::class)
        ->whereUlid('agent')->name('agents.next-start');
    Route::post('/agents/{agent}/stop-holds/{hold}/release', ReleaseStopHoldController::class)
        ->whereUlid(['agent', 'hold'])->name('agents.release-stop-hold');
});
