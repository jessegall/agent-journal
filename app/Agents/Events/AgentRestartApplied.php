<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRestartEvent;

/**
 * The restart is applied: the session works on the new settings from its next turn on.
 */
final readonly class AgentRestartApplied implements AgentRestartEvent
{
    public function __construct(public string $restartId, public string $agentId, public string $sessionId) {}
}
