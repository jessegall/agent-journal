<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Enums\ProcessLane;
use App\Engine\Shell\Enums\ProcessStage;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * One process as a reader sees it now: the process with the last lines it printed, when it started, when it last
 * changed, the id of the request or background process its timed segments are kept under, and who stopped it.
 */
final readonly class ProcessObservation
{
    /**
     * @param  ProcessResource  $process
     * @param  string  $requestId
     * @param  int  $queuePosition
     * @param  list<QueueSlotHolder>  $slotHolders  what runs while the process waits in the line; none for any other
     * @param  bool  $isShortOfMemory  whether the line holds it up as too little memory is free for it
     * @param  Option<string>  $stopperName  none for a process nobody asked to stop
     * @param  Option<string>  $waitReason  why the line waits for free memory; none for a process it does not hold up
     * @param  Option<ProcessOrigin>  $origin  whose it is and what it is shown with; none for one no chat shows
     * @param  Option<ProcessProgress>  $progress  how far it is or was; none for one that does not print that
     * @param  Option<ProcessLane>  $lane  where it runs or waits; none for one that ended
     * @param  Option<ProcessMemory>  $memory  the most it held, or what it needs while it waits; none when nobody knows
     * @param  Option<bool>  $waitSignal  whether its output says it waits for something elsewhere; none when it says nothing
     * @param  Option<LineWait>  $lineWait  what holds its line up; none while nothing does
     */
    public function __construct(
        public ProcessResource $process,
        public string $requestId,
        public int $queuePosition,
        public array $slotHolders = [],
        public bool $isShortOfMemory = false,
        public Option $stopperName = new None(),
        public Option $waitReason = new None(),
        public Option $origin = new None(),
        public Option $progress = new None(),
        public Option $lane = new None(),
        public Option $memory = new None(),
        public Option $waitSignal = new None(),
        public Option $lineWait = new None(),
    ) {}

    /**
     * The same observation with only the last characters of the output, as many as a reader shows.
     */
    public function withOutputEnd(): self
    {
        return clone ($this, ['process' => $this->process->withOutputEnd(Process::OUTPUT_END_CHARACTER_LIMIT)]);
    }

    /**
     * The same observation with only the last lines of the output.
     */
    public function withLastLines(int $linesLimit): self
    {
        return clone ($this, ['process' => $this->process->withLastLines($linesLimit)]);
    }

    /**
     * How far a process that did not end well was when it ended; none for one that runs, ended well, was done with its
     * step, or did not print it.
     *
     * @return Option<int>
     */
    public function lastPercentage(): Option
    {
        $endedWell = $this->process->exitCode->isSameAs(new Some(0));

        return $this->progress
            ->filter(fn (ProcessProgress $progress): bool => $progress->isUnfinished()
                && ! $endedWell
                && ! $this->process->status->isPending())
            ->map(static fn (ProcessProgress $progress): int => $progress->percentage);
    }

    /**
     * How far the process is.
     */
    public function stage(): ProcessStage
    {
        return ProcessStage::of($this->process);
    }

    /**
     * The process as an agent reads it: how far it is at the time, its exit code and what it printed. One that waits in the
     * line comes with what runs before it.
     *
     * @param  CarbonInterface  $now
     * @return array<string, mixed>
     */
    public function detailsAt(CarbonInterface $now): array
    {
        $process = $this->process->toArray();

        return array_filter([
            'number' => $process['number'],
            'status' => $this->stage()->value,
            'statusLabel' => $this->statusLabel($now),
            'progress' => $this->progressText()->getOrElse(null),
            'waitReason' => $this->waitReason->getOrElse(null),
            'exitCode' => $process['exitCode'],
            'runningNow' => $this->holderLabels(),
            'output' => $process['output'],
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * How far the process is, as an agent reads it; none for one that does not print that.
     *
     * @return Option<string>
     */
    private function progressText(): Option
    {
        return $this->progress->map(static fn (ProcessProgress $progress): string => $progress->text());
    }

    /**
     * What an agent reads about a process it just started or changed: which one it is and how far it is at the time.
     *
     * @param  CarbonInterface  $now
     * @return array<string, mixed>
     */
    public function receiptAt(CarbonInterface $now): array
    {
        return [
            'id' => $this->process->id,
            ...Arr::only($this->detailsAt($now), ['number', 'status', 'statusLabel', 'waitReason']),
        ];
    }

    /**
     * What runs while the process waits, as an agent reads it.
     *
     * @return list<string>
     */
    private function holderLabels(): array
    {
        return array_map(static fn (QueueSlotHolder $holder): string => $holder->label(), $this->slotHolders);
    }

    /**
     * Whether the process still runs.
     */
    public function isRunning(): bool
    {
        return $this->process->status->is(ProcessStatus::Running);
    }

    /**
     * How long the process ran: until now while it runs, until it began to wait while it waits, and until it last changed
     * once it ended.
     */
    public function elapsedMs(CarbonInterface $now): int
    {
        $end = $this->process->waitingSince
            ->map(static fn (string $since): CarbonInterface => Carbon::parse($since))
            ->getOrElse($this->isRunning() ? $now : $this->process->updatedAt);

        foreach ($this->process->countsFrom() as $from) {
            return (int) max(0, Carbon::parse($from)->diffInMilliseconds($end));
        }

        return 0;
    }

    /**
     * The queued status with its place in the shared queue. Why it waits stands where the process is opened.
     */
    public function queuedLabel(): string
    {
        $place = Number::ordinal($this->queuePosition, app()->getLocale());

        return __('core.engine.shell.process_observation.queued', ['place' => $place]);
    }

    /**
     * The queued status as a row shows it, with what the process waits for.
     */
    public function rowLabel(): string
    {
        return $this->lineWait->map($this->waitingLabel(...))->getOrCall($this->queuedLabel(...));
    }

    /**
     * What the process is short of when the wait is its own, else its place with what the line waits for.
     */
    private function waitingLabel(LineWait $wait): string
    {
        if ($wait->processId === $this->process->id) {
            return $wait->words();
        }

        return $this->queuedLabel().' · '.lcfirst($wait->causeWords());
    }

    /**
     * How far the process is, with its queue place, its running time or why it was stopped.
     */
    public function statusLabel(CarbonInterface $now): string
    {
        return match ($this->stage()) {
            ProcessStage::Queued => $this->queuedLabel(),
            ProcessStage::Starting => __('core.engine.shell.process_observation.starting'),
            ProcessStage::Running => $this->runningLabel($now),
            ProcessStage::Waiting => __('core.engine.shell.process_observation.waiting'),
            ProcessStage::Stopping => __('core.engine.shell.process_observation.stopping'),
            ProcessStage::Finished => $this->finishedLabel(),
            ProcessStage::Stopped => $this->stoppedLabel(),
        };
    }

    /**
     * The running status with the elapsed minutes or seconds.
     */
    private function runningLabel(CarbonInterface $now): string
    {
        $seconds = intdiv($this->elapsedMs($now), 1000);

        if ($seconds < 60) {
            $time = __('core.engine.shell.process_observation.seconds', ['seconds' => $seconds]);
        } else {
            $time = __('core.engine.shell.process_observation.minutes', ['minutes' => intdiv($seconds, 60)]);
        }

        return __('core.engine.shell.process_observation.running', ['time' => $time]);
    }

    /**
     * Whether an ended process passed or failed by its exit code, or that nobody knows.
     */
    private function finishedLabel(): string
    {
        return $this->process->exitCode
            ->map(static fn (int $code): string => $code === 0
                ? __('core.engine.shell.process_observation.passed')
                : __('core.engine.shell.process_observation.failed'))
            ->getOrElse(__('core.engine.shell.process_observation.finished'));
    }

    /**
     * The stopped status with who stopped it or why, as far as that is known.
     */
    private function stoppedLabel(): string
    {
        $idleMinutes = $this->process->idleMinutes->getOrElse(0);

        return $this->process->stopReason
            ->map(fn (StopReason $reason): string => $reason->label($idleMinutes, $this->stopperName))
            ->getOrElse(__('core.engine.shell.process_observation.stopped'));
    }
}
