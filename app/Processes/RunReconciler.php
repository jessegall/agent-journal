<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * Settles runs whose supervisor fell silent: after a minute without a heartbeat every segment not yet ended is lost with
 * an incomplete capture, never inferred a success. A lost attempt records Unknown provisionally, so a late signed
 * result may still correct it.
 */
final readonly class RunReconciler
{
    public const int REPLAY_WINDOW_SECONDS = 60;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private RunOutcomeRecorder $outcomes,

    ) {}

    /**
     * @return int the number of runs marked lost
     */
    public function reconcile(CarbonImmutable $now): int
    {
        $moment = $now->subSeconds(self::REPLAY_WINDOW_SECONDS);
        $runs = $this->run->silentSince($moment, 200)->many()->resolve();

        $lost = 0;

        foreach ($runs as $candidate) {
            if ($this->markLostIfSilent($moment, $candidate)) {
                $lost++;
            }
        }

        return $lost;
    }

    private function markRunLost(ProcessRun $run): void
    {
        $segments = $run->segments()->limit(ProcessRun::SEGMENT_LIMIT)->get();
        $open = $segments->reject(fn (SegmentRun $segment) => $segment->lifecycle->isFinal());

        foreach ($open as $segment) {
            $segment->lose();
        }

        $run->markLost();
        $this->outcomes->record($run, RunLogicalResult::Unknown, RunResultSource::Provisional);
    }

    private function markLostIfSilent(CarbonImmutable $moment, ProcessRun $candidate): bool
    {
        // A heartbeat can arrive before the lock is acquired.
        $stillSilent = $this->run->silentSinceWithId($moment, $candidate->id)->locked()->optional()->resolve();

        if ($stillSilent->isEmpty()) {
            return false;
        }

        $run = $stillSilent->get();
        $this->markRunLost($run);

        return true;
    }
}
