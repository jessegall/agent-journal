<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * Someone asked a run's program to stop its turn.
 */
final readonly class DriverRunStopRequested implements DriverRunEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
