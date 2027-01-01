<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * How far a change an agent proposed to an image is.
 */
enum ImageProposalStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Approved = 'approved';
    case Declined = 'declined';
    case Replaced = 'replaced';

    /**
     * The status as a user reads it.
     */
    public function label(): string
    {
        return __("toolkits.proposal.status.{$this->value}");
    }

    /**
     * The tone the status shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting => StateTone::Warn,
            self::Approved => StateTone::Good,
            self::Declined, self::Replaced => StateTone::Quiet,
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
            self::Declined, self::Replaced => IconStatus::Cancelled,
        };
    }
}
