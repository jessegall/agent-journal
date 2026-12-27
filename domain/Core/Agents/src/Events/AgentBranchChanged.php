<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent works on another Git branch than before.
 */
final readonly class AgentBranchChanged implements AgentChangeEvent, AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $branch,
    ) {}
}
