<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use Domain\Core\Agents\Enums\NativeStatus;

/**
 * A native child started, finished or was interrupted in a run of its host.
 */
final readonly class NativeOccurrenceChanged implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $hostActorId,
        public string $runId,
        public string $occurrence,
        public NativeStatus $status,
        public bool $isFirst,
        public string $subject,
    ) {}

    /**
     * Whether the child is running now.
     */
    public function isRunning(): bool
    {
        return $this->status->is(NativeStatus::Running);
    }
}
