<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Filters;

use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The filters of the tasks list: the tasks still to finish, the finished ones, or all.
 */
enum TaskListFilter: string implements ListFilter
{
    case All = '';
    case Open = 'open';
    case Done = 'done';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => 'All',
            self::Open => 'Open',
            self::Done => 'Done',
        };
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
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
