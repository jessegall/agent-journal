<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Hooks\HookController;
use App\Deprecated\Http\Controllers\Hooks\NarrationController;
use App\Deprecated\Http\Controllers\Hooks\StackInspectionController;
use App\Deprecated\Http\Controllers\Hooks\TerminalWakeController;
use App\Deprecated\Http\Middleware\Agents\AuthenticateAgent;
use Illuminate\Support\Facades\Route;

Route::post('/hooks/journal/agent-narrated', NarrationController::class)
    ->middleware([AuthenticateAgent::class])
    ->name('hooks.journal.agent-narrated');

Route::post('/hooks/journal/terminal-wake', TerminalWakeController::class)
    ->middleware([AuthenticateAgent::class])
    ->name('hooks.journal.terminal-wake');

Route::post('/hooks/{driver}', HookController::class)
    ->where('driver', '[a-z][a-z0-9-]*')
    ->middleware([AuthenticateAgent::class])
    ->name('hooks.reply');

Route::middleware(['web', 'auth'])
    ->get('/hooks/stacks/{agentId}/{sessionId}', StackInspectionController::class)
    ->whereUlid(['agentId', 'sessionId'])
    ->name('hooks.stacks.show');
