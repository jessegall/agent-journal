<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentRuntimeEvent;
use App\Bus\Results\DefersUntilCommit;

/**
 * An agent made a session its current runtime under a new generation, replacing every earlier one.
 */
final readonly class AgentRuntimeAdopted implements AgentEvent, AgentRuntimeEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $agentId,
        public string $sessionId,
        public int $runtimeGeneration,
    ) {}
}
