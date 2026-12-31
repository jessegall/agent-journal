<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A driver run's turn ended: its token no longer works, and its hook calls stay.
 */
final readonly class DriverRunEnded implements DriverRunEvent, DriverRunSessionEvent, DriverRunShownEvent, DriverRunStateEvent
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  bool  $droppedOut  whether the turn broke off, nobody stopped it and no other road goes on with it
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public bool $droppedOut = false,
    ) {}
}
