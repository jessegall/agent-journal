<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent was created.
 */
final readonly class AgentCreated implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $name,
        public bool $isNative = false,
    ) {}
}
