<?php

declare(strict_types=1);

use App\Deprecated\Http\Middleware\Agents\AuthenticateAgent;
use App\Deprecated\Http\Middleware\Mcp\LimitMcpMessage;
use App\Deprecated\Http\Middleware\Mcp\SetCallDeadline;
use App\Deprecated\Mcp\Servers\JournalServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web(JournalServer::PATH, JournalServer::class)
    ->middleware([AuthenticateAgent::class, LimitMcpMessage::class, SetCallDeadline::class, 'throttle:journal-mcp'])
    ->name('mcp.journal');
