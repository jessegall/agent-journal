<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReconcileLostRuns;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\LoseSegmentRun\LoseSegmentRunCommand;
use App\Deprecated\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use App\Deprecated\Processes\Commands\ReconcileLostRuns\ReconcileLostRunsCommand;

/**
 * Settles runs whose supervisor fell silent: after a minute without a heartbeat every segment not yet ended is lost with
 * an incomplete capture, never inferred a success. A lost attempt records Unknown provisionally, so a late signed
 * result may still correct it. The answer is the number of runs marked lost.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReconcileLostRunsHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock(ReadLock::SkipLocked)]
        private ProcessRunResolver $runs,

    ) {}

    /**
     * @return Generator<int, LoseSegmentRunCommand|RecordRunOutcomeCommand, mixed, int>
     */
    public function handle(ReconcileLostRunsCommand $command): Generator
    {
        $runs = $this->runs->lostCandidates($command->limit)->resolve();

        foreach ($runs as $run) {
            foreach ($this->openSegmentsOf($run) as $segment) {
                yield new LoseSegmentRunCommand($run->id, $segment->id);
            }

            $run->markLost();

            yield new RecordRunOutcomeCommand($run->id, RunLogicalResult::Unknown, RunResultSource::Provisional);
        }

        return $runs->count();
    }

    /**
     * The run's segments that have not ended, which are lost with it.
     *
     * @return iterable<SegmentRun>
     */
    private function openSegmentsOf(ProcessRun $run): iterable
    {
        $segments = $run->segmentsAtMost(ProcessRun::SEGMENT_LIMIT);

        return $segments->reject(static fn (SegmentRun $segment) => $segment->lifecycle->isFinal());
    }
}
