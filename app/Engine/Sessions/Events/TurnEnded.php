<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A turn of a run ended: the program stopped and the journal let the stop through.
 */
final readonly class TurnEnded implements DriverRunEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $turnId,
    ) {}
}
