<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far one run of an automation is. A run that waits has not done its work yet; every other status is its end.
 */
enum RunStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Stopped = 'stopped';

    /**
     * The words a user reads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => __('automation.run_status.waiting'),
            self::Succeeded => __('automation.run_status.succeeded'),
            self::Failed => __('automation.run_status.failed'),
            self::Cancelled => __('automation.run_status.cancelled'),
            self::Stopped => __('automation.run_status.stopped'),
        };
    }
}
