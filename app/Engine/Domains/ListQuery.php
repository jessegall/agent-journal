<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The records a list page shows, in their order: its own domain's query, which the page narrows and pages, or one page
 * of another domain's records that domain's store already ran and paged.
 *
 * @template TModel of Model
 */
final readonly class ListQuery
{
    /**
     * @param  Builder<TModel>|LengthAwarePaginator<int, TModel>  $records
     */
    public function __construct(private Builder|LengthAwarePaginator $records) {}

    /**
     * One page of the records: the query narrowed by the page and paged, or the store's page as it is.
     *
     * @param  callable(Builder<TModel>): void  $narrow
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(int $size, callable $narrow): LengthAwarePaginator
    {
        if ($this->records instanceof LengthAwarePaginator) {
            return $this->records;
        }

        $query = clone $this->records;
        $narrow($query);

        return $query->paginate($size);
    }

    /**
     * Whether the records can be searched by words: a store's page took the words itself, and a query's model must
     * find its rows by words.
     */
    public function isSearchable(): bool
    {
        if ($this->records instanceof LengthAwarePaginator) {
            return true;
        }

        return Reflector::of($this->records->getModel()::class)->uses(MatchesWords::class);
    }
}
