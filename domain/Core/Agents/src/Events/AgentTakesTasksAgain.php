<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent that took no new tasks takes them again.
 */
final readonly class AgentTakesTasksAgain implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
    ) {}
}
