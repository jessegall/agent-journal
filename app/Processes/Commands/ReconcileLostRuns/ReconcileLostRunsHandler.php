<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReconcileLostRuns;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\LoseSegmentRun\LoseSegmentRunCommand;
use App\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Enums\ReadLock;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Settles runs whose supervisor fell silent: after a minute without a heartbeat every segment not yet ended is lost with
 * an incomplete capture, never inferred a success. A lost attempt records Unknown provisionally, so a late signed
 * result may still correct it. The answer is the number of runs marked lost.
 */
#[Atomic]
final readonly class ReconcileLostRunsHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock(ReadLock::SkipLocked), Scoped(ProcessRunResolver::LOST_CANDIDATES)]
        private ProcessRunResolver $runs,

    ) {}

    /**
     * @return Generator<int, LoseSegmentRunCommand|RecordRunOutcomeCommand, mixed, int>
     */
    public function handle(ReconcileLostRunsCommand $command): Generator
    {
        $runs = $this->runs->resolve();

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
