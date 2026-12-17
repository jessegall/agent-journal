<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use Domain\Core\Agents\Enums\SubagentType;

/**
 * An agent became the subagent of another.
 */
final readonly class SubagentLinked implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $parentActorId,
        public SubagentType $type,
    ) {}
}
