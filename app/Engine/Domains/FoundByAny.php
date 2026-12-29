<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;

/**
 * Keeps the rows any of several finds gives, each find by an index of its own, and fetches them by their key.
 */
final readonly class FoundByAny
{
    /**
     * Keeps the rows whose key one of the finds gives, where each find selects only keys.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  list<Query\Builder>  $finds
     */
    public static function keep(Builder $query, array $finds): void
    {
        $found = array_shift($finds);

        if ($found === null) {
            $query->whereRaw('false');

            return;
        }

        foreach ($finds as $find) {
            $found->unionAll($find);
        }

        /**
         * @var literal-string $key
         */
        $key = $query->getModel()->getQualifiedKeyName();

        /**
         * @var literal-string $keys
         */
        $keys = $found->toSql();

        // An array of keys is fetched by the key's index, however many rows the database thinks the finds give.
        $query->whereRaw("{$key} = any(array({$keys}))", $found->getBindings());
    }
}
