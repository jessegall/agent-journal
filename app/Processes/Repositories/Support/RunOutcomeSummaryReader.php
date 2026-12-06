<?php

declare(strict_types=1);

namespace App\Processes\Repositories\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Processes\RunSnapshotReader;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\RunOutcomeResolver;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * Reads a run's outcome for the reader beside RunSnapshotReader, but only its safe summary: the run must belong to
 * the selected project, and the reader must be its responsible actor, the user its request entitled, or someone the
 * actor-and-project policy lets read the whole run. Who may open the full run is asked again of that policy.
 */
final readonly class RunOutcomeSummaryReader
{
    public function __construct(
        private CurrentActor $actors,
        #[Resolver]
        private RunOutcomeResolver $runOutcomeResolver,
        #[Resolver]
        private ProcessRunResolver $processRunResolver,
    ) {}

    /**
     * @return Option<RunOutcomeSummaryData>
     */
    public function summaryOf(string $runId): Option
    {
        $run = $this->processRunResolver->forAnyoneInProjectWithId($runId)->optional()->resolve();

        return $run
            ->filter(fn (ProcessRun $found) => $this->canHearOf($found))
            ->flatMap($this->outcomeSummaryOf(...));
    }

    /**
     * Whether the existing actor-and-project policy lets the reader read the whole run.
     */
    public function canOpenFullRun(string $runId): bool
    {
        return $this->processRunResolver->isFullyReadable($runId)->resolve();
    }

    private function canHearOf(ProcessRun $run): bool
    {
        return $run->hasOutcomeFor($this->actors->actor()) || $this->canOpenFullRun($run->id);
    }

    private function summary(ProcessRun $run, RunOutcome $outcome): RunOutcomeSummaryData
    {
        $runResource = $run->asResource();
        $outcomeResource = $outcome->asResource();

        $label = $outcomeResource->result->summaryFor($run->plan);
        $attemptReference = substr($outcome->attempt_id, -8);

        $completedAt = $outcomeResource->updatedAt;
        $canOpenFullRun = $this->canOpenFullRun($runResource->id);

        return new RunOutcomeSummaryData(
            $runResource->id,
            $label,
            $runResource->projectId,
            $attemptReference,
            $outcomeResource->result->value,
            $completedAt,
            $canOpenFullRun,
        );
    }

    /**
     * @return Option<RunOutcomeSummaryData>
     */
    private function outcomeSummaryOf(ProcessRun $found): Option
    {
        return $this->runOutcomeResolver->forRun($found)->optional()->resolve()
            ->map(fn (RunOutcome $outcome) => $this->summary($found, $outcome));
    }
}
