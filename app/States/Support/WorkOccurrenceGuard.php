<?php

declare(strict_types=1);

namespace App\States\Support;

use App\Resolvers\Agents\AgentResolver;
use App\States\Contracts\Work\WorkOccurrenceGuard as WorkOccurrenceGuardContract;
use App\States\Engine\References\Exceptions\WorkOccurrenceStale;
use App\Support\References\WorkOccurrence;

/**
 * The restart state's guard: locks the restart a tick works on, and refuses the tick once the restart no longer
 * waits for its turn to stop.
 */
final readonly class WorkOccurrenceGuard implements WorkOccurrenceGuardContract
{
    public function lockAndRequireLive(WorkOccurrence $occurrence): void
    {
        $restartId = $occurrence->subjectId();
        $restart = AgentResolver::holdingRestart($restartId)->locked()->one()->resolve()->restarts()->findOrFail($restartId);

        if (! $restart->stage->isOpen()) {
            throw WorkOccurrenceStale::for($occurrence);
        }
    }
}
