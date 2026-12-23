<?php

declare(strict_types=1);

namespace Domain\Plans\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * The status of a plan: written as a draft, approved by a user, started by its first task. Completed and Cancelled end it.
 */
enum PlanStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Draft = 'draft';
    case AwaitingApproval = 'awaiting';
    case Approved = 'approved';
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
            self::AwaitingApproval => __('plans.status.label.awaiting_approval'),
            self::Approved => __('plans.status.label.approved'),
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
            self::Draft, self::AwaitingApproval, self::Approved => IconStatus::Open,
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
            self::Draft => StateTone::Quiet,
            self::AwaitingApproval => StateTone::Waiting,
            self::Approved => StateTone::Good,
            self::Started => StateTone::Busy,
            self::Completed => StateTone::Good,
            self::Cancelled => StateTone::Quiet,
        };
    }

    /**
     * Whether a plan of this status can go to the next one, or stays as it is.
     */
    public function leadsTo(self $next): bool
    {
        return $next === $this || match ($next) {
            self::Draft => $this->isOneOf(self::AwaitingApproval, self::Approved),
            self::AwaitingApproval => $this === self::Draft,
            self::Approved => $this === self::AwaitingApproval,
            self::Started => $this === self::Approved,
            self::Completed, self::Cancelled => true,
        };
    }

    /**
     * Whether a user still has to approve a plan of this status before work on it starts.
     */
    public function needsApproval(): bool
    {
        return $this === self::Draft || $this === self::AwaitingApproval;
    }

    /**
     * Whether the status is one a plan ends in.
     */
    public function isEnded(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
