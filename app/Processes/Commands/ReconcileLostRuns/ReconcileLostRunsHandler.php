<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReconcileLostRuns;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\Option;

/**
 * Settles runs whose supervisor fell silent: after a minute without a heartbeat every segment not yet ended is lost with
 * an incomplete capture, never inferred a success. A lost attempt records Unknown provisionally, so a late signed
 * result may still correct it. The answer is the number of runs marked lost.
 */
#[Atomic]
final readonly class ReconcileLostRunsHandler implements CommandHandler
{
    public const int REPLAY_WINDOW_SECONDS = 60;

    /**
     * @return Generator<int, RecordRunOutcomeCommand, mixed, int>
     */
    public function handle(ReconcileLostRunsCommand $command): Generator
    {
        $moment = CarbonImmutable::now()->subSeconds(self::REPLAY_WINDOW_SECONDS);

        $candidates = ProcessRunResolver::silentSince($moment, 200)->many()->resolve();

        $lost = 0;

        foreach ($candidates as $candidate) {
            $silent = $this->stillSilent($moment, $candidate);

            if ($silent->isEmpty()) {
                continue;
            }

            $run = $silent->get();

            $this->markRunLost($run);
            $lost++;

            yield new RecordRunOutcomeCommand($run->id, RunLogicalResult::Unknown, RunResultSource::Provisional);
        }

        return $lost;
    }

    /**
     * The run locked when it is still silent; a heartbeat can arrive before the lock is taken.
     *
     * @return Option<ProcessRun>
     */
    private function stillSilent(CarbonImmutable $moment, ProcessRun $candidate): Option
    {
        return ProcessRunResolver::silentSinceWithId($moment, $candidate->id)->locked()->optional()->resolve();
    }

    private function markRunLost(ProcessRun $run): void
    {
        $segments = $run->segmentsAtMost(ProcessRun::SEGMENT_LIMIT);
        $open = $segments->reject(static fn (SegmentRun $segment) => $segment->lifecycle->isFinal());

        foreach ($open as $segment) {
            $segment->lose();
        }

        $run->markLost();
    }
}
