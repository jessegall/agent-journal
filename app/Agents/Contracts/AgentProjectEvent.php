<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\AgentEntity;
use App\Agents\Events\AgentEvent;

/**
 * A fact about a change to the project where an agent works.
 */
interface AgentProjectEvent extends AgentEntity, AgentEvent
{
    public string $agentId { get; }
}
