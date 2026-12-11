<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent was updated.
 */
final readonly class AgentUpdated implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $name,
    ) {}
}
