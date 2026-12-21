<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Plans\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which plans a list shows: every plan, those under way or drafted, or those that ended.
 */
enum PlanListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Started = 'started';
    case AwaitingApproval = 'awaiting';
    case Approved = 'approved';
    case Draft = 'draft';
    case Ended = 'ended';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('plans.filters.list.label.all'),
            self::Started => __('plans.filters.list.label.started'),
            self::AwaitingApproval => PlanStatus::AwaitingApproval->label(),
            self::Approved => PlanStatus::Approved->label(),
            self::Draft => __('plans.filters.list.label.draft'),
            self::Ended => __('plans.filters.list.label.ended'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Started => $query->scopes(['withStatuses' => [PlanStatus::Started]]),
            self::AwaitingApproval => $query->scopes(['withStatuses' => [PlanStatus::AwaitingApproval]]),
            self::Approved => $query->scopes(['withStatuses' => [PlanStatus::Approved]]),
            self::Draft => $query->scopes(['withStatuses' => [PlanStatus::Draft]]),
            self::Ended => $query->scopes(['withStatuses' => [PlanStatus::Completed, PlanStatus::Cancelled]]),
        };
    }
}
