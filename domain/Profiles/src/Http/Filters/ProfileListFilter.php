<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which profiles a list shows: every one, the main agent's, the changed shipped ones or the removed.
 */
enum ProfileListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case MainAgent = 'main-agent';
    case Changed = 'changed';
    case Removed = 'removed';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('profiles.filters.list.label.all'),
            self::MainAgent => __('profiles.filters.list.label.main_agent'),
            self::Changed => __('profiles.filters.list.label.changed'),
            self::Removed => __('profiles.filters.list.label.removed'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::MainAgent => $query->scopes(['forMainAgent']),
            self::Changed => $query->scopes(['changedFromShipped']),
            self::Removed => $query->scopes(['removed']),
        };
    }
}
