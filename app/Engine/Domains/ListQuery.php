<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The records a list page shows, in their order: a store hands it to the page, which narrows and pages it, so no
 * caller adds conditions of its own to a store's query.
 *
 * @template TModel of Model
 */
final readonly class ListQuery
{
    /**
     * @param  Builder<TModel>  $query
     */
    public function __construct(private Builder $query) {}

    /**
     * The model the listed records are.
     *
     * @return class-string<TModel>
     */
    public function modelClass(): string
    {
        return $this->query->getModel()::class;
    }

    /**
     * One page of the records, after the page narrows their query.
     *
     * @param  callable(Builder<TModel>): void  $narrow
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(int $size, callable $narrow): LengthAwarePaginator
    {
        $query = clone $this->query;
        $narrow($query);

        return $query->paginate($size);
    }
}
