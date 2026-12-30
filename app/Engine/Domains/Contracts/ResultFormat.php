<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * How much of each record a find gives back. It decides what is read as well.
 *
 * @template-covariant TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
 */
interface ResultFormat
{
    /**
     * The records of the query that fit the filters, each as the closure gives it.
     *
     * @template TModel of Model
     * @template TRecord
     *
     * @param  ResourceFilters<TModel>  $filters
     * @param  ModelQuery<TModel>  $query
     * @param  Closure(TModel): TRecord  $recordOf
     * @return TResult
     */
    public function read(
        ResourceFilters $filters,
        ModelQuery $query,
        Closure $recordOf,
    ): Collection|LengthAwarePaginator|array;
}
