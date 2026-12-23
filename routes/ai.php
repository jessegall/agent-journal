<?php

declare(strict_types=1);

use App\Http\Middleware\ActAsDriverRun;
use App\Http\Middleware\ActAsToolCaller;
use App\Http\Middleware\AllowMoreTime;
use App\Mcp\JournalServer;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Laravel\Mcp\Facades\Mcp;

// The tools for a signed-in user, who the commands run as; without a sign-in nothing is listed, read or changed.
Mcp::web('/mcp', JournalServer::class)->middleware([AllowMoreTime::class, 'web', 'auth']);

// A driver the journal runs reaches the same tools as its run's actor, named by the run's token, with no session. The
// subagents it starts itself share that token, and each acts as its own actor.
Mcp::web('/agent/mcp/v1', JournalServer::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware([AllowMoreTime::class, ActAsDriverRun::class, ActAsToolCaller::class]);
