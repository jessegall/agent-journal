<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent shown as taking no news is no longer shown so.
 */
final readonly class AgentNewsTakenAgain implements AgentEvent, AgentNewsEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
    ) {}
}
