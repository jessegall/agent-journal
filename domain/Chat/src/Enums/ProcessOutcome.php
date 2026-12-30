<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessStage;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Data\ProcessProgressData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Carbon\CarbonInterface;
use Domain\Chat\Data\RecordCardValueData;

/**
 * What became of a command, as its card and its dialog both say it: it starts, runs, waits for something elsewhere or is
 * being stopped, it was stopped,
 * it ended without a known exit code, or it ended well or badly.
 */
enum ProcessOutcome: string
{
    use ComparesSelf;

    case Queued = 'queued';
    case Starting = 'starting';
    case Running = 'running';
    case Waiting = 'waiting';
    case Stopping = 'stopping';
    case Stopped = 'stopped';
    case Finished = 'finished';
    case Success = 'success';
    case Failed = 'failed';

    /**
     * What became of the process.
     */
    public static function of(ProcessResource $process): self
    {
        return match (ProcessStage::of($process)) {
            ProcessStage::Queued => self::Queued,
            ProcessStage::Starting => self::Starting,
            ProcessStage::Running => self::Running,
            ProcessStage::Waiting => self::Waiting,
            ProcessStage::Stopping => self::Stopping,
            ProcessStage::Stopped => self::Stopped,
            ProcessStage::Finished => self::ofExitCode($process->exitCode),
        };
    }

    /**
     * What became of a command that ended by itself.
     *
     * @param  Option<int>  $exitCode
     * @return self
     */
    private static function ofExitCode(Option $exitCode = new None()): self
    {
        return $exitCode
            ->map(static fn (int $code): self => $code === 0 ? self::Success : self::Failed)
            ->getOrElse(self::Finished);
    }

    /**
     * Whether the command still runs, be it in its first or its last seconds.
     */
    public function isBusy(): bool
    {
        return in_array($this, [self::Starting, self::Running, self::Waiting, self::Stopping], true);
    }

    /**
     * The outcome in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Queued => __('chat.process_outcome.queued'),
            self::Starting => __('chat.process_outcome.starting'),
            self::Running => __('chat.process_outcome.running'),
            self::Waiting => __('chat.process_outcome.waiting'),
            self::Stopping => __('chat.process_outcome.stopping'),
            self::Stopped => __('chat.process_outcome.stopped'),
            self::Finished => __('chat.process_outcome.finished'),
            self::Success => __('chat.process_outcome.success'),
            self::Failed => __('chat.process_outcome.failed'),
        };
    }

    /**
     * The words for the outcome of the observed process: who stopped one that was stopped, or why, and the outcome in
     * words for any other.
     */
    public static function wordsOf(ProcessObservation $observation, CarbonInterface $now): string
    {
        $outcome = self::of($observation->process);

        if ($outcome->is(self::Stopped)) {
            return $observation->statusLabel($now);
        }

        return $outcome->label();
    }

    /**
     * The state the icon of the process shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Queued => IconStatus::Open,
            self::Waiting => IconStatus::Resting,
            self::Starting, self::Running, self::Stopping => IconStatus::Working,
            self::Stopped => IconStatus::Cancelled,
            self::Finished, self::Success => IconStatus::Done,
            self::Failed => IconStatus::Failed,
        };
    }

    /**
     * The tone the outcome shows in: busy while it runs, good when it ended well, bad when it failed, a warning otherwise.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Queued, self::Waiting => StateTone::Waiting,
            self::Starting, self::Running, self::Stopping => StateTone::Busy,
            self::Success => StateTone::Good,
            self::Stopped, self::Finished => StateTone::Warn,
            self::Failed => StateTone::Danger,
        };
    }

    /**
     * The outcome with how long the process ran, as its card shows it: with its place in the line while it waits, counted
     * on while it runs, and red with its exit code once it failed.
     */
    public function valueOf(ProcessObservation $observation, CarbonInterface $now): RecordCardValueData
    {
        $label = RecordCardValueData::text($this->label());
        $process = $observation->process;

        if ($this->is(self::Queued)) {
            return RecordCardValueData::text($observation->queuedLabel());
        }

        if ($process->startedAt->isEmpty()) {
            return $label;
        }

        $startedAt = $process->countsFrom()->get();
        $elapsedMs = $observation->elapsedMs($now);

        return match ($this) {
            self::Running => self::runningValueOf($observation, $startedAt),
            self::Waiting => RecordCardValueData::waiting(__('chat.command_card.waiting'), $process->id),
            self::Stopping => RecordCardValueData::running($startedAt, __('chat.command_card.stopping')),
            self::Success => RecordCardValueData::ended($elapsedMs, __('chat.command_card.passed')),
            self::Finished => RecordCardValueData::ended($elapsedMs, __('chat.command_card.finished')),
            self::Stopped => self::stoppedValueOf($observation, $elapsedMs),
            self::Failed => self::failedValueOf($observation, $elapsedMs),
            default => $label,
        };
    }

    /**
     * How long the process runs, with how far it is; a server has no end to be on its way to.
     */
    private static function runningValueOf(ProcessObservation $observation, string $startedAt): RecordCardValueData
    {
        $process = $observation->process;
        $value = RecordCardValueData::running($startedAt, __('chat.command_card.running'));

        return $value->ofProcess($process->id, $observation->progress->map(ProcessProgressData::ofProgress(...)));
    }

    /**
     * How long the stopped process ran, and how far it was when it said so.
     */
    private static function stoppedValueOf(ProcessObservation $observation, int $elapsedMs): RecordCardValueData
    {
        $label = $observation->lastPercentage()
            ->map(static fn (int $percentage): string => __('chat.command_card.stopped_at', [
                'percentage' => $percentage,
            ]))
            ->getOrElse(__('chat.command_card.stopped'));

        return RecordCardValueData::ended($elapsedMs, $label);
    }

    /**
     * The failed process's elapsed time and exit code.
     */
    private static function failedValueOf(ProcessObservation $observation, int $elapsedMs): RecordCardValueData
    {
        $process = $observation->process;
        $code = $process->exitCode->get();

        $label = $observation->lastPercentage()
            ->map(static fn (int $percentage): string => __('chat.command_card.failed_at', [
                'percentage' => $percentage,
                'code' => $code,
            ]))
            ->getOrElse(__('chat.command_card.failed', ['code' => $code]));

        return RecordCardValueData::ended($elapsedMs, $label, StateTone::Danger);
    }
}
