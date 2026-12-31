<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * How far a plugin an agent proposed is.
 */
enum PluginProposalStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Approved = 'approved';
    case Refused = 'refused';
    case Failed = 'failed';
    case Replaced = 'replaced';

    /**
     * The status as a user reads it.
     */
    public function label(): string
    {
        return __("plugins.proposal.status.{$this->value}");
    }

    /**
     * The tone the status shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting => StateTone::Warn,
            self::Approved => StateTone::Good,
            self::Refused, self::Replaced => StateTone::Quiet,
            self::Failed => StateTone::Danger,
        };
    }

    /**
     * The state the icon of the proposal shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Waiting => IconStatus::Waiting,
            self::Approved => IconStatus::Done,
            self::Refused, self::Replaced => IconStatus::Cancelled,
            self::Failed => IconStatus::Failed,
        };
    }
}
