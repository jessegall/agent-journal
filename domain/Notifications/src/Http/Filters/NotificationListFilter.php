<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The filters of the notifications list: every notification, or only those not read yet.
 */
enum NotificationListFilter: string implements ListFilter
{
    use ComparesSelf;
    case All = 'all';
    case Unread = 'unread';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('notifications.filters.list.label.all'),
            self::Unread => __('notifications.filters.list.label.unread'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Unread => $query->scopes(['unread']),
        };
    }
}
