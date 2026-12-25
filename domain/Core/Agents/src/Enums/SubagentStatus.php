<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\ListItemGroupData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use App\Http\Pages\Contracts\ListedStatus;
use Override;

/**
 * The status of a subagent, whoever started it: at work, waiting for its next turn, interrupted before it was done, or
 * finished.
 */
enum SubagentStatus: string implements ListedStatus
{
    use ComparesSelf;

    case Starting = 'starting';
    case Running = 'running';
    case Waiting = 'waiting';
    case Interrupted = 'interrupted';
    case Stopped = 'stopped';
    case Finished = 'finished';

    /**
     * The status of a native child.
     */
    public static function ofNative(NativeStatus $status): self
    {
        return match ($status) {
            NativeStatus::Running => self::Running,
            NativeStatus::Interrupted => self::Interrupted,
            NativeStatus::Finished => self::Finished,
        };
    }

    /**
     * The word that names the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Starting => __('agents.subagent_status.label.starting'),
            self::Running => __('agents.subagent_status.label.running'),
            self::Waiting => __('agents.subagent_status.label.waiting'),
            self::Interrupted => __('agents.subagent_status.label.interrupted'),
            self::Stopped => __('agents.subagent_status.label.stopped'),
            self::Finished => __('agents.subagent_status.label.finished'),
        };
    }

    /**
     * Whether the subagent's work can be dismissed from the lists.
     */
    public function isOver(): bool
    {
        return $this->isOneOf(self::Finished, self::Stopped, self::Interrupted);
    }

    /**
     * The group of a list the subagents of the status stand in, the finished ones folded.
     */
    #[Override]
    public function group(): ListItemGroupData
    {
        return ListItemGroupData::ofStatus($this, $this->label(), self::cases(), $this->is(self::Finished));
    }

    /**
     * The state the subagent's icon shows, for a wait that needs nobody.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Running => IconStatus::Working,
            self::Starting => IconStatus::Open,
            self::Waiting => IconStatus::Resting,
            self::Interrupted, self::Stopped => IconStatus::Failed,
            self::Finished => IconStatus::Done,
        };
    }

    /**
     * The tone the subagent's state badge shows in, for a wait that needs nobody.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Running => StateTone::Busy,
            self::Starting, self::Waiting => StateTone::Waiting,
            self::Interrupted, self::Stopped => StateTone::Danger,
            self::Finished => StateTone::Good,
        };
    }
}
