<?php

declare(strict_types=1);

use App\Http\Middleware\ActAsDriverRun;
use App\Mcp\JournalServer;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Laravel\Mcp\Facades\Mcp;

// The tools for a signed-in user, who the commands run as; without a sign-in nothing is listed, read or changed.
Mcp::web('/mcp', JournalServer::class)->middleware(['web', 'auth']);

// A program the journal runs reaches the same tools as its run's actor, named by the run's token, with no session.
Mcp::web('/agent/mcp/v1', JournalServer::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware(ActAsDriverRun::class);
