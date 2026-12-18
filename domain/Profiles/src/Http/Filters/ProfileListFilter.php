<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which profiles a list shows: every one or the profile of the main agent.
 */
enum ProfileListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case MainAgent = 'main-agent';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('profiles.filters.list.label.all'),
            self::MainAgent => __('profiles.filters.list.label.main_agent'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::MainAgent => $query->scopes(['forMainAgent']),
        };
    }
}
