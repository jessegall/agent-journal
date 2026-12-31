<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * The driver of a run starts to compact the context of its agent.
 */
final readonly class RunCompactionStarted implements DriverRunEvent, DriverRunShownEvent, DriverRunStateEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
