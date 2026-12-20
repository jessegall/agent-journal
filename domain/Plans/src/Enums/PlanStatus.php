<?php

declare(strict_types=1);

namespace Domain\Plans\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * The status of a plan. Completed and Cancelled end it.
 */
enum PlanStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Draft = 'draft';
    case Started = 'started';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * The word a plan's reader names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => __('plans.status.label.draft'),
            self::Started => __('plans.status.label.started'),
            self::Completed => __('plans.status.label.completed'),
            self::Cancelled => __('plans.status.label.cancelled'),
        };
    }

    /**
     * The state the plan's icon shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Draft => IconStatus::Open,
            self::Started => IconStatus::Working,
            self::Completed => IconStatus::Done,
            self::Cancelled => IconStatus::Cancelled,
        };
    }

    /**
     * The tone a plan's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Draft => StateTone::Waiting,
            self::Started => StateTone::Busy,
            self::Completed => StateTone::Good,
            self::Cancelled => StateTone::Quiet,
        };
    }

    /**
     * Whether the status is one a plan ends in.
     */
    public function isEnded(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
