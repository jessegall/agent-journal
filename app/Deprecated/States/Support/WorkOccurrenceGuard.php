<?php

declare(strict_types=1);

namespace App\Deprecated\States\Support;

use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\States\Contracts\Work\WorkOccurrenceGuard as WorkOccurrenceGuardContract;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\References\Exceptions\WorkOccurrenceStale;
use App\Deprecated\Support\References\WorkOccurrence;

/**
 * The restart state's guard: locks the agent whose stack the tick runs on, with its restarts, and refuses the tick
 * once the restart it works on no longer waits for its turn to stop.
 *
 * @deprecated
 */
final readonly class WorkOccurrenceGuard implements WorkOccurrenceGuardContract
{
    public function lockAndRequireLive(WorkOccurrence $occurrence, StackTarget $target): void
    {
        $agent = AgentResolver::one($target->agentId)->locked()->resolve();
        $restart = $agent->restarts->findOrFail($occurrence->subjectId());

        if (! $restart->stage->isOpen()) {
            throw WorkOccurrenceStale::for($occurrence);
        }
    }
}
