<?php

declare(strict_types=1);

use App\Http\Middleware\ActAsDriverRun;
use App\Mcp\JournalServer;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', JournalServer::class);

// A program the journal runs reaches the same tools as its run's actor, named by the run's token, with no session.
Mcp::web('/agent/mcp/v1', JournalServer::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware(ActAsDriverRun::class);
