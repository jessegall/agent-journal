<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * The agent of a run works on while its driver compacts its context.
 */
final readonly class RunCompactionBesideWork implements DriverRunEvent, DriverRunShownEvent, DriverRunStateEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
