<?php

declare(strict_types=1);

namespace App\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which processes a list shows: those that run or wait for their turn, or also those that ended.
 */
enum ProcessListFilter: string implements ListFilter
{
    use ComparesSelf;

    case Pending = 'pending';
    case All = 'all';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('core.filters.process_list.pending'),
            self::All => __('core.filters.process_list.all'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::Pending => $query->scopes(['pendingInBackground']),
            self::All => null,
        };
    }
}
