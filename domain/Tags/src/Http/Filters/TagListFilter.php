<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which tags a list holds: all of them, or those one record has.
 */
enum TagListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Once = 'once';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('tags.filter.all'),
            self::Once => __('tags.filter.once'),
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter(Builder $query): void
    {
        if ($this->is(self::Once)) {
            $query->scopes(['usedOnce']);
        }
    }
}
