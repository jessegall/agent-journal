<?php

declare(strict_types=1);

use App\Http\Middleware\Agents\AuthenticateAgent;
use App\Http\Middleware\Mcp\LimitMcpMessage;
use App\Http\Middleware\Mcp\SetCallDeadline;
use App\Mcp\Servers\BoostDocumentationServer;
use App\Mcp\Servers\JournalServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web(JournalServer::PATH, JournalServer::class)
    ->middleware([AuthenticateAgent::class, LimitMcpMessage::class, SetCallDeadline::class, 'throttle:journal-mcp'])
    ->name('mcp.journal');

if (BoostDocumentationServer::isAvailable()) {
    Mcp::web(BoostDocumentationServer::PATH, BoostDocumentationServer::class)
        ->middleware([AuthenticateAgent::class, LimitMcpMessage::class, SetCallDeadline::class, 'throttle:journal-mcp'])
        ->name('mcp.boost');
}
