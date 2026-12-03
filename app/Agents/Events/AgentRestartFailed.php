<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;

/**
 * The restart failed, so the session goes on as it was.
 */
final readonly class AgentRestartFailed implements AgentRestartEvent
{
    public function __construct(public string $restartId, public string $agentId, public string $sessionId) {}
}
