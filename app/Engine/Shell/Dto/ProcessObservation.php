<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * One process as a reader sees it now: the process with the last lines it printed, when it started, when it last
 * changed, and the id of the request or background process its timed segments are kept under.
 */
final readonly class ProcessObservation
{
    public function __construct(
        public ProcessResource $process,
        public string $requestId,
        public int $queuePosition,
    ) {}

    /**
     * The same observation with only the last lines of the output.
     */
    public function withLastLines(int $linesLimit): self
    {
        return clone ($this, ['process' => $this->process->withLastLines($linesLimit)]);
    }

    /**
     * Whether the process still runs.
     */
    public function isRunning(): bool
    {
        return $this->process->status->is(ProcessStatus::Running);
    }

    /**
     * How long the process ran: until now while it runs, and until it last changed once it ended.
     */
    public function elapsedMs(CarbonInterface $now): int
    {
        $end = $this->isRunning() ? $now : $this->process->updatedAt;

        foreach ($this->process->startedAt as $startedAt) {
            return (int) max(0, Carbon::parse($startedAt)->diffInMilliseconds($end));
        }

        return 0;
    }

    /**
     * The queued status with its place in the shared queue.
     */
    public function queuedLabel(): string
    {
        $place = Number::ordinal($this->queuePosition, app()->getLocale());

        return __('core.engine.shell.process_observation.queued', ['place' => $place]);
    }

    /**
     * The status with its queue place or running time.
     */
    public function statusLabel(CarbonInterface $now): string
    {
        return match ($this->process->status) {
            ProcessStatus::Queued => $this->queuedLabel(),
            ProcessStatus::Running => $this->runningLabel($now),
            ProcessStatus::Finished => __('core.engine.shell.process_observation.finished'),
            ProcessStatus::Stopped => __('core.engine.shell.process_observation.stopped'),
        };
    }

    /**
     * The running status with the elapsed minutes or seconds.
     */
    private function runningLabel(CarbonInterface $now): string
    {
        if ($this->process->startedAt->isEmpty()) {
            return __('core.engine.shell.process_observation.starting');
        }

        $seconds = intdiv($this->elapsedMs($now), 1000);

        $time = $seconds < 60
            ? __('core.engine.shell.process_observation.seconds', ['seconds' => $seconds])
            : __('core.engine.shell.process_observation.minutes', ['minutes' => intdiv($seconds, 60)]);

        return __('core.engine.shell.process_observation.running', ['time' => $time]);
    }
}
