<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Events\AgentEvent;

/**
 * A fact about a change to the project where an agent works.
 */
interface AgentProjectEvent extends AgentEvent
{
    public string $agentId { get; }

    public string $projectId { get; }
}
