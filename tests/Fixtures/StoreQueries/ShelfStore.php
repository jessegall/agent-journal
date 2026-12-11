<?php

declare(strict_types=1);

namespace Tests\Fixtures\StoreQueries;

use App\Engine\Domains\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store that hands out queries, and reads that do not.
 */
final class ShelfStore
{
    public function bookQuery(): Builder
    {
        return Book::query();
    }

    public function labels(Shelf $shelf): HasMany
    {
        return $shelf->labels();
    }

    public function listQuery(): ListQuery
    {
        return new ListQuery(Book::query());
    }

    public function all(): Collection
    {
        return $this->newestFirst()->get();
    }

    private function newestFirst(): Builder
    {
        return Book::query()->newestFirst();
    }
}
