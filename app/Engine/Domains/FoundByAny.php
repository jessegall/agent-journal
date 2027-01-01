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
     * @param  Builder<*>  $query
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

    /**
     * Keeps the rows one of the finds gives and puts those with the highest score first, where each find selects the key
     * of a row as found_key and its score.
     *
     * @param  Builder<*>  $query
     * @param  list<Query\Builder>  $finds
     */
    public static function rank(Builder $query, array $finds): void
    {
        $found = array_shift($finds);

        if ($found === null) {
            $query->whereRaw('false');

            return;
        }

        foreach ($finds as $find) {
            $found->unionAll($find);
        }

        $model = $query->getModel();

        $best = $query->getQuery()->newQuery()
            ->fromSub($found, 'found')
            ->select('found_key')
            ->selectRaw('max(score) as score')
            ->groupBy('found_key');

        if ($query->getQuery()->columns === null) {
            $query->select($model->qualifyColumn('*'));
        }

        $query->joinSub($best, 'best', 'best.found_key', '=', $model->getQualifiedKeyName())->orderByDesc('best.score');
    }

    /**
     * Keeps the rows whose column holds a value the find gives, which the database reads by the column's index.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  literal-string  $column
     * @param  Query\Builder  $find
     */
    public static function keepWithin(Builder $query, string $column, Query\Builder $find): void
    {
        /**
         * @var literal-string $values
         */
        $values = $find->toSql();

        $query->whereRaw("{$column} = any(array({$values}))", $find->getBindings());
    }
}
