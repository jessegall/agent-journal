<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent was deleted; its actor stays.
 */
final readonly class AgentDeleted implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
    ) {}
}
