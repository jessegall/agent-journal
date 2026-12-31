<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Sessions\Enums\CompactionEnd;

/**
 * The compaction of the context of a run is over.
 */
final readonly class RunCompactionEnded implements DriverRunEvent, DriverRunShownEvent, DriverRunStateEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public CompactionEnd $end,
    ) {}
}
