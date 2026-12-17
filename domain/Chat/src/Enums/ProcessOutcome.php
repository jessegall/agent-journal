<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Enums\IconMark;
use App\Http\Enums\StateTone;

/**
 * What became of a command, as its card and its dialog both say it: it runs, it was stopped, it ended without a known
 * exit code, or it ended well or badly.
 */
enum ProcessOutcome: string
{
    use ComparesSelf;

    case Running = 'running';
    case Stopped = 'stopped';
    case Finished = 'finished';
    case Success = 'success';
    case Failed = 'failed';

    /**
     * What became of the process.
     */
    public static function of(ProcessResource $process): self
    {
        return match (true) {
            $process->status->is(ProcessStatus::Running) => self::Running,
            $process->status->is(ProcessStatus::Stopped) => self::Stopped,
            $process->exitCode->isEmpty() => self::Finished,
            $process->exitCode->get() === 0 => self::Success,
            default => self::Failed,
        };
    }

    /**
     * The outcome in words.
     */
    public function label(): string
    {
        return match ($this) {
            self::Running => __('chat.process_outcome.running'),
            self::Stopped => __('chat.process_outcome.stopped'),
            self::Finished => __('chat.process_outcome.finished'),
            self::Success => __('chat.process_outcome.success'),
            self::Failed => __('chat.process_outcome.failed'),
        };
    }

    /**
     * The mark the outcome shows on its card's icon: busy while it runs, a tick when it ended well, failed when it failed.
     */
    public function mark(): IconMark
    {
        return match ($this) {
            self::Running => IconMark::Busy,
            self::Stopped => IconMark::Ended,
            self::Finished, self::Success => IconMark::Done,
            self::Failed => IconMark::Failed,
        };
    }

    /**
     * The tone the outcome shows in: busy while it runs, good when it ended well, a warning otherwise.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Running => StateTone::Busy,
            self::Success => StateTone::Good,
            self::Stopped, self::Finished, self::Failed => StateTone::Warn,
        };
    }
}
