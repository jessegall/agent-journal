<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Events\AgentEvent;

/**
 * A fact about a restart of an agent's running session.
 */
interface AgentRestartEvent extends AgentEvent
{
    public string $restartId { get; }

    public string $agentId { get; }
}
