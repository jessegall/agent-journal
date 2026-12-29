<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A driver run's turn ended: its token no longer works, and its hook calls stay.
 */
final readonly class DriverRunEnded implements DriverRunEvent, DriverRunSessionEvent, DriverRunShownEvent, DriverRunStateEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
