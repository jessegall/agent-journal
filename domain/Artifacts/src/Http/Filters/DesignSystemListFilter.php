<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which design systems a list shows: every one that is chosen somewhere.
 */
enum DesignSystemListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';

    #[Override]
    public function label(): string
    {
        return __('artifacts.filters.list.label.all');
    }

    #[Override]
    public function filter(Builder $query): void {}
}
