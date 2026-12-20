<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * How far a prepared change is. One whose outcome is unknown may have been done: the service got the request and never
 * answered.
 */
enum IntegrationChangeStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Sending = 'sending';
    case Sent = 'sent';
    case NotSent = 'not_sent';
    case Refused = 'refused';
    case Expired = 'expired';
    case Unknown = 'unknown';

    /**
     * The status as a user reads it.
     */
    public function label(): string
    {
        return __("integrations.change_status.{$this->value}");
    }

    /**
     * The tone the status shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting, self::Unknown => StateTone::Warn,
            self::Sent => StateTone::Good,
            self::Sending, self::NotSent, self::Refused, self::Expired => StateTone::Quiet,
        };
    }

    /**
     * The state the icon of the change shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Waiting, self::Sending, self::Unknown => IconStatus::Waiting,
            self::Sent => IconStatus::Done,
            self::NotSent, self::Refused, self::Expired => IconStatus::Cancelled,
        };
    }

    /**
     * Whether nothing happens with the change any more.
     */
    public function isEnded(): bool
    {
        return ! $this->isOneOf(self::Waiting, self::Sending);
    }
}
