<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\SubagentStatus;

/**
 * The latest observed progress of a journal subagent on its assignment.
 */
final readonly class SubagentProgressReported implements AgentEvent
{
    public function __construct(
        public string $parentActorId,
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $inboxId,
        public string $name,
        public SubagentStatus $status,
        public CarbonImmutable $changedAt,
    ) {}
}
