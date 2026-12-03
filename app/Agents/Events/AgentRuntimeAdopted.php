<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRuntimeEvent;
use App\Sessions\Events\SessionEvent;

/**
 * An agent made a session its current runtime under a new generation, replacing every earlier one.
 */
final readonly class AgentRuntimeAdopted implements AgentRuntimeEvent, SessionEvent
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public int $runtimeGeneration,
    ) {}
}
