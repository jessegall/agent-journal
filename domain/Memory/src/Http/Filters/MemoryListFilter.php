<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which memories a list shows: those still held, the permanent ones, those that faded, or every one.
 */
enum MemoryListFilter: string implements ListFilter
{
    use ComparesSelf;

    case Active = 'active';
    case Permanent = 'permanent';
    case Faded = 'faded';
    case All = 'all';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::Active => __('memory.filters.list.label.active'),
            self::Permanent => __('memory.filters.list.label.permanent'),
            self::Faded => __('memory.filters.list.label.faded'),
            self::All => __('memory.filters.list.label.all'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::Active => $query->scopes(['held']),
            self::Permanent => $query->scopes(['permanent']),
            self::Faded => $query->scopes(['faded']),
            self::All => null,
        };
    }
}
