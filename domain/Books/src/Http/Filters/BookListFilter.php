<?php

declare(strict_types=1);

namespace Domain\Books\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which books a list shows: every one.
 */
enum BookListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';

    #[Override]
    public function label(): string
    {
        return __('books.filters.list.label.all');
    }

    #[Override]
    public function filter(Builder $query): void {}
}
