<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent was updated.
 */
readonly class AgentUpdated implements AgentChangeEvent, AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $name,
    ) {}
}
