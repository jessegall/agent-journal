<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Filters;

use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The filters of the notifications list: every notification, or only those not read yet.
 */
enum NotificationListFilter: string implements ListFilter
{
    case All = '';
    case Unread = 'unread';

    public function label(): string
    {
        return match ($this) {
            self::All => 'All',
            self::Unread => 'Unread',
        };
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Unread => $query->scopes(['unread']),
        };
    }
}
