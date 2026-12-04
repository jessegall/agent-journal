<?php

declare(strict_types=1);

namespace App\Agents\States\Support;

use App\Agents\Models\AgentRestart;
use App\States\Contracts\Work\WorkOccurrenceGuard;
use App\States\Engine\References\Exceptions\WorkOccurrenceStale;
use App\Support\References\WorkOccurrence;

/**
 * Locks the restart a tick works on, and refuses the tick once the restart no longer waits for its turn to stop.
 */
final readonly class RestartOccurrenceGuard implements WorkOccurrenceGuard
{
    public function lockAndRequireLive(WorkOccurrence $occurrence): void
    {
        $restart = AgentRestart::findLocked($occurrence->subjectId);

        if (! $restart->stage->isOpen()) {
            throw WorkOccurrenceStale::for($occurrence);
        }
    }
}
