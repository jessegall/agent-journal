<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A hook call of a run that changes what shows of the agent: a turn or session starts or ends, or a usage report
 * comes with it.
 */
final readonly class DriverRunShownChanged implements DriverRunShownEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}
}
