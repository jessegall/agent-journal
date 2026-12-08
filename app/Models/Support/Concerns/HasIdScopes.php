<?php

declare(strict_types=1);

namespace App\Models\Support\Concerns;

use App\Support\IdListPage;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes every journal model has for reading its records by id and in bounded batches; a record a command names
 * is read with #[Bind].
 */
trait HasIdScopes
{
    /**
     * The records with one of the ids.
     *
     * @param  Builder<static>  $query
     * @param  list<string>|string  $ids
     */
    #[Scope]
    protected function withId(Builder $query, array|string $ids): void
    {
        $query->whereKey($ids);
    }

    /**
     * The records after the page's cursor, one more than its limit so the caller sees whether more follow.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function onIdPage(Builder $query, IdListPage $page): void
    {
        if ($page->afterId !== null) {
            $key = $query->getModel()->getQualifiedKeyName();

            $query->where($key, '>', $page->afterId);
        }

        $query->limit($page->limit + 1);
    }

    /**
     * At most this many records.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function atMost(Builder $query, int $limit): void
    {
        $query->limit($limit);
    }
}
