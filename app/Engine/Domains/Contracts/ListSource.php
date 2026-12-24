<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\ReloadSignalReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The records a list page shows, in their order.
 *
 * @template TRecord of object
 */
interface ListSource
{
    /**
     * One page of the records, narrowed by the page's own filter where the source still can be.
     *
     * @param  int  $size
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return LengthAwarePaginator<int, covariant TRecord>
     */
    public function paginate(int $size, callable $filter): LengthAwarePaginator;

    /**
     * How many records the filter leaves; none where the source cannot say.
     *
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return Option<int>
     */
    public function count(callable $filter): Option;

    /**
     * How many records the filter leaves for each value of the column; none where the source cannot say.
     *
     * @param  string  $column
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return array<string, int>
     */
    public function countByValue(string $column, callable $filter): array;

    /**
     * The event groups that change the records; none for records that name none.
     *
     * @param  ReloadSignalReader  $signals
     * @return list<class-string>
     */
    public function reloadSignals(ReloadSignalReader $signals): array;

    /**
     * Whether the records can be searched by words.
     */
    public function isSearchable(): bool;
}
