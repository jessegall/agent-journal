<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use Domain\Core\Agents\Enums\AgentStartType;

/**
 * An agent became the child agent of another.
 */
final readonly class AgentLinked implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $parentActorId,
        public AgentStartType $type,
    ) {}
}
