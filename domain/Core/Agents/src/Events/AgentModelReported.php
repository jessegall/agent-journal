<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent's driver says it works on another model than it said before.
 */
final readonly class AgentModelReported implements AgentChangeEvent, AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $model,
        public bool $hasOrigin,
    ) {}
}
