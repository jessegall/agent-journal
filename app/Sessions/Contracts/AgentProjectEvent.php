<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\Events\SessionEvent;

/**
 * A fact about a change to the project where an agent works.
 */
interface AgentProjectEvent extends SessionEvent
{
    public string $agentId { get; }
}
