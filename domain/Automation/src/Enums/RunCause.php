<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What set a run of an automation off.
 */
enum RunCause: string
{
    use ComparesSelf;

    case Time = 'time';
    case RunNow = 'run_now';
    case Said = 'said';
    case Event = 'event';
    case Check = 'check';

    /**
     * Whether the run came from an event reported by a domain.
     */
    public function isEvent(): bool
    {
        return in_array($this, [self::Event, self::Said, self::Check], true);
    }

    /**
     * The words a user reads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Time => __('automation.run_cause.time'),
            self::RunNow => __('automation.run_cause.run_now'),
            self::Said => __('automation.run_cause.said'),
            self::Event => __('automation.run_cause.event'),
            self::Check => __('automation.check.label'),
        };
    }
}
