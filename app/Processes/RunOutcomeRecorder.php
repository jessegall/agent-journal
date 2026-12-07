<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Processes\Models\RunResultConflict;
use App\Resolvers\Processes\ProcessRunResolver;

/**
 * Records a run attempt's logical result once, under the attempt's own lock: the first authoritative result wins over
 * loss evidence that arrives with it or after it; a signed result corrects a provisional Unknown in place; and a
 * second authoritative result that disagrees is refused and kept as a conflict.
 */
final readonly class RunOutcomeRecorder
{
    public function record(ProcessRun $run, RunLogicalResult $result, RunResultSource $source): void
    {
        $locked = ProcessRunResolver::lockedForAnyActor($run->id)->resolve();

        $locked->outcome
            ->map(fn (RunOutcome $outcome) => $this->settle($outcome, $result, $source))
            ->getOrCall(fn () => $locked->createRunOutcome($result, $source));
    }

    private function settle(RunOutcome $kept, RunLogicalResult $result, RunResultSource $source): RunOutcome
    {
        if ($this->shouldKeepOutcome($source, $kept, $result)) {
            return $kept;
        }

        if ($kept->isProvisional()) {
            $kept->correct($result, $source);

            return $kept;
        }

        RunResultConflict::create($kept, $result);

        return $kept;
    }

    private function shouldKeepOutcome(
        \App\Processes\Enums\RunResultSource $source,
        \App\Processes\Models\RunOutcome $kept,
        \App\Processes\Enums\RunLogicalResult $result,
    ): bool
    {
        return ! $source->isAuthoritative() || $kept->isResult($result);
    }
}
