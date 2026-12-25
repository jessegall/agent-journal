<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Contracts\ProcessReader;

/**
 * Tells whether an actor may still write where it works.
 */
final readonly class OngoingWorkReader
{
    public function __construct(private DriverRunStore $runs, private ProcessReader $processes) {}

    /**
     * Whether the actor has a run that has not ended, or a command in the background that waits or runs.
     */
    public function isWorking(string $actorId): bool
    {
        $hasOpenRun = $this->runs->exists(DriverRunFilters::byActors($actorId)->open());

        return $hasOpenRun || $this->processes->runningInBackgroundOf($actorId) !== [];
    }
}
