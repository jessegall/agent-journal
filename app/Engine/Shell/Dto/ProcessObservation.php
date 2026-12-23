<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\ProcessStage;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * One process as a reader sees it now: the process with the last lines it printed, when it started, when it last
 * changed, the id of the request or background process its timed segments are kept under, and who stopped it.
 */
final readonly class ProcessObservation
{
    /**
     * The most characters of the command an agent gets.
     */
    private const int COMMAND_CHARACTERS_LIMIT = 160;

    /**
     * @param  ProcessResource  $process
     * @param  string  $requestId
     * @param  int  $queuePosition
     * @param  list<QueueSlotHolder>  $slotHolders  what runs while the process waits in the line; none for any other
     * @param  Option<string>  $stopperName  none for a process nobody asked to stop
     */
    public function __construct(
        public ProcessResource $process,
        public string $requestId,
        public int $queuePosition,
        public array $slotHolders = [],
        public Option $stopperName = new None(),
    ) {}

    /**
     * The same observation with only the last lines of the output.
     */
    public function withLastLines(int $linesLimit): self
    {
        return clone ($this, ['process' => $this->process->withLastLines($linesLimit)]);
    }

    /**
     * How far the process is.
     */
    public function stage(): ProcessStage
    {
        return ProcessStage::of($this->process);
    }

    /**
     * The process as an agent reads it, with how far it is at the time and the first line of its command. One that waits
     * in the line comes with what runs before it.
     *
     * @param  CarbonInterface  $now
     * @return array<string, mixed>
     */
    public function detailsAt(CarbonInterface $now): array
    {
        $details = [
            ...$this->process->toArray(),
            'command' => $this->commandLine(),
            'status' => $this->stage()->value,
            'statusLabel' => $this->statusLabel($now),
        ];

        if ($this->slotHolders === []) {
            return $details;
        }

        return [
            ...$details,
            'runningNow' => $this->holderLabels(),
        ];
    }

    /**
     * The start of the first line of the command.
     */
    private function commandLine(): string
    {
        $command = trim($this->process->command);
        $line = Str::before($command, "\n");

        if ($line !== $command) {
            $line = "{$line} …";
        }

        return mb_strimwidth($line, 0, self::COMMAND_CHARACTERS_LIMIT, '…');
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
     * How far the process is, with its queue place, its running time or why it was stopped.
     */
    public function statusLabel(CarbonInterface $now): string
    {
        return match ($this->stage()) {
            ProcessStage::Queued => $this->queuedLabel(),
            ProcessStage::Starting => __('core.engine.shell.process_observation.starting'),
            ProcessStage::Running => $this->runningLabel($now),
            ProcessStage::Stopping => __('core.engine.shell.process_observation.stopping'),
            ProcessStage::Finished => __('core.engine.shell.process_observation.finished'),
            ProcessStage::Stopped => $this->stoppedLabel(),
        };
    }

    /**
     * The running status with the elapsed minutes or seconds.
     */
    private function runningLabel(CarbonInterface $now): string
    {
        $seconds = intdiv($this->elapsedMs($now), 1000);

        $time = $seconds < 60
            ? __('core.engine.shell.process_observation.seconds', ['seconds' => $seconds])
            : __('core.engine.shell.process_observation.minutes', ['minutes' => intdiv($seconds, 60)]);

        return __('core.engine.shell.process_observation.running', ['time' => $time]);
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
