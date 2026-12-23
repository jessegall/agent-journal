<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RequestProcessReview;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\ProcessActivityData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessorTimeCache;
use App\Engine\Shell\ProcessSupervisor;

#[Handles(RequestProcessReviewCommand::class)]
final readonly class RequestProcessReviewHandler extends CommandHandler
{
    public function __construct(
        private DriverRegistry $drivers,
        private ShellSegmentReader $segments,
        private ProcessorTimeCache $times,
        private Settings $settings,
    ) {}

    /**
     * Requests the review from the agent, with what the process does now.
     */
    public function handle(Process $process): void
    {
        $activity = $this->activityOf($process);
        $stopsAfter = $this->settings->numberOf(ProcessSupervisor::STOP_AFTER_MINUTES);

        $process->requestReview($activity, $stopsAfter);
    }

    /**
     * What the process does now. Of a command its driver moved to the background only the driver has the output.
     */
    private function activityOf(Process $process): ProcessActivityData
    {
        $segments = $this->segments->segmentsOfCall($process->tool_call_id);
        $programIds = [$process->id, ...$segments->ids()];

        return ProcessActivityData::from([
            'minutesRunning' => $process->minutesRunning(),
            'isOutputKnown' => ! $process->isMovedByDriver(),
            'processorUse' => $this->times->useOf($process->actor_id, $programIds),
            'minutesSilent' => $this->minutesSilentOf($process),
        ]);
    }

    /**
     * The whole minutes since the process last printed something; none when it printed nothing.
     *
     * @param  Process  $process
     * @return Option<int>
     */
    private function minutesSilentOf(Process $process): Option
    {
        $now = now()->getTimestamp();

        return $this->drivers->processLauncherFor($process->processDriver())
            ->lastPrintedAt($process->actor_id, $process->id)
            ->map(static fn (int $at): int => intdiv(max(0, $now - $at), 60));
    }
}
