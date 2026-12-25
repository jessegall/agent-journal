<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Puts the records of a query in an order the values of a column have, such as that of the sections of a list.
 */
trait SortsByValue
{
    /**
     * Sorts by the position of the value in the column first, and by the order the query had after that.
     *
     * @param  Builder<covariant Model>  $query
     * @param  literal-string  $column
     * @param  array<array-key, int>  $positions  by the value
     */
    private static function sortByValue(Builder $query, string $column, array $positions): void
    {
        $before = $query->getQuery()->clone();
        $position = json_encode($positions, JSON_THROW_ON_ERROR);

        $query->reorder()->orderByRaw("(?::jsonb->>{$column})::int", [$position]);

        $sorted = $query->getQuery();

        $sorted->orders = array_merge((array) $sorted->orders, (array) $before->orders);

        $sorted->addBinding($before->getRawBindings()['order'], 'order');
    }
}
