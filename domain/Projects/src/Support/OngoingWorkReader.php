<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads whether something of an actor still runs, and whether that may write where it works.
 */
#[Scoped]
final readonly class OngoingWorkReader
{
    public function __construct(private DriverRunStore $runs, private ProcessReader $processes) {}

    /**
     * Whether the actor has a run that has not ended, or a command in the background that waits or runs.
     */
    public function isWorking(string $actorId): bool
    {
        return $this->hasOpenRun($actorId) || $this->processes->runningInBackgroundOf($actorId) !== [];
    }

    /**
     * Whether the actor has a run that has not ended, or a command in the background that may write files. A server or a
     * monitor of an idle actor may stay on for days and does not count.
     */
    public function isWriting(string $actorId): bool
    {
        return $this->hasOpenRun($actorId)
            || array_any($this->processes->runningInBackgroundOf($actorId), self::mayWrite(...));
    }

    /**
     * Whether the process is of a type that may write files where its actor works.
     */
    private static function mayWrite(ProcessResource $process): bool
    {
        return $process->type->mayWriteFiles();
    }

    /**
     * Whether the actor has a run that has not ended.
     */
    private function hasOpenRun(string $actorId): bool
    {
        return $this->runs->exists(DriverRunFilters::byActors($actorId)->open());
    }
}
