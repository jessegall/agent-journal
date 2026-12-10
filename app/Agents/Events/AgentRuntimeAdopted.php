<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRuntimeEvent;

/**
 * An agent made a session its current runtime under a new generation, replacing every earlier one.
 *
 * @deprecated
 */
final readonly class AgentRuntimeAdopted implements AgentEvent, AgentRuntimeEvent
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public int $runtimeGeneration,
    ) {}
}
