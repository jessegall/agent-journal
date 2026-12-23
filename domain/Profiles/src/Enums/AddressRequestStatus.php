<?php

declare(strict_types=1);

namespace Domain\Profiles\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * Whether the addresses an agent requested still wait for a user, or what the user decided.
 */
enum AddressRequestStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Allowed = 'allowed';
    case Refused = 'refused';

    /**
     * The status as a user reads it.
     */
    public function label(): string
    {
        return __("profiles.address_request.status.{$this->value}");
    }

    /**
     * The tone the status shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting => StateTone::Warn,
            self::Allowed => StateTone::Good,
            self::Refused => StateTone::Quiet,
        };
    }

    /**
     * The state the icon of the request shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Waiting => IconStatus::Waiting,
            self::Allowed => IconStatus::Done,
            self::Refused => IconStatus::Cancelled,
        };
    }
}
