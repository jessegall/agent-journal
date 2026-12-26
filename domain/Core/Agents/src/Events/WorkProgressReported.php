<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\WorkStatus;

/**
 * The latest observed progress of a journal child agent on its assignment.
 */
final readonly class WorkProgressReported implements AgentEvent
{
    public function __construct(
        public string $parentActorId,
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $inboxId,
        public string $name,
        public WorkStatus $status,
        public CarbonImmutable $changedAt,
    ) {}
}
