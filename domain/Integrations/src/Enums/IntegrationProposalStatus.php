<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * How far a proposal of an agent is: it waits for the user, was decided, ran out, or made place for a newer one.
 */
enum IntegrationProposalStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Approved = 'approved';
    case Denied = 'denied';
    case Expired = 'expired';
    case Replaced = 'replaced';

    /**
     * The status as a user reads it.
     */
    public function label(): string
    {
        return __("integrations.proposal_status.{$this->value}");
    }

    /**
     * The tone the status shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting => StateTone::Warn,
            self::Approved => StateTone::Good,
            self::Denied, self::Expired, self::Replaced => StateTone::Quiet,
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
            self::Denied, self::Expired, self::Replaced => IconStatus::Cancelled,
        };
    }
}
