<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which projects a list shows: every one or those an agent can work in now.
 */
enum ProjectListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Ready = 'ready';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('projects.filters.list.label.all'),
            self::Ready => __('projects.filters.list.label.ready'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Ready => $query->scopes(['withReadySource']),
        };
    }
}
