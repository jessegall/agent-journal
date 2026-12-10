<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Concerns;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Processes\Data\RunOutcomeSummaryData;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use PhpOption\Option;

/**
 * Reads a run's outcome summary for a reader: the run must belong to the selected project, and the reader must be its
 * responsible actor, the user its request entitled, or someone the actor-and-project policy lets read the whole run.
 *
 * @deprecated
 */
trait ResolvesRunOutcomeSummaries
{
    /**
     * @return Option<RunOutcomeSummaryData>
     */
    private static function outcomeSummaryFor(string $runId, ActorReference $reader): Option
    {
        $found = ProcessRunResolver::option($runId)->acrossActors()->resolve();
        $canOpenFullRun = ProcessRunResolver::isFullyReadable($runId)->resolve();
        $readable = $found->filter(static fn (ProcessRun $run) => $canOpenFullRun || $run->hasOutcomeFor($reader));

        return $readable->flatMap(static fn (ProcessRun $run) => $run->outcomeSummary($canOpenFullRun));
    }
}
