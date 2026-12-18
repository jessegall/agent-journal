<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The filters of the tasks list: the tasks still to finish, the finished ones, or all.
 */
enum TaskListFilter: string implements ListFilter
{
    use ComparesSelf;
    case All = 'all';
    case Open = 'open';
    case Done = 'done';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('tasks.filters.list.label.all'),
            self::Open => __('tasks.filters.list.label.open'),
            self::Done => __('tasks.filters.list.label.done'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Open => $query->scopes(['notEnded']),
            self::Done => $query->scopes(['ended']),
        };
    }
}
