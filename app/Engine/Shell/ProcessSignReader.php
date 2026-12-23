<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Dto\ProcessSigns;
use App\Engine\Shell\Models\Process;

/**
 * Reads what tells whether a running background process still does its work.
 */
final readonly class ProcessSignReader
{
    public function __construct(
        private DriverRegistry $drivers,
        private ShellSegmentReader $segments,
        private ProcessorTimes $times,
    ) {}

    /**
     * How long the process runs, when it last printed something and whether its programs use the processor.
     */
    public function signsOf(Process $process): ProcessSigns
    {
        $isMoved = $process->isMovedByDriver();
        $ids = $isMoved ? $this->segments->segmentsOfCall($process->tool_call_id)->ids() : [$process->id];

        return new ProcessSigns(
            $process->minutesRunning(),
            ! $isMoved,
            $isMoved ? new None() : $this->minutesSilentOf($process),
            $this->times->useOf($process->actor_id, $ids),
        );
    }

    /**
     * The whole minutes since the process last printed something; none when it printed nothing.
     *
     * @param  Process  $process
     * @return Option<int>
     */
    private function minutesSilentOf(Process $process): Option
    {
        return $this->drivers->processLauncherFor($process->processDriver())
            ->lastPrintedAt($process->actor_id, $process->id)
            ->map(static fn (int $at): int => intdiv(max(0, now()->getTimestamp() - $at), 60));
    }
}
