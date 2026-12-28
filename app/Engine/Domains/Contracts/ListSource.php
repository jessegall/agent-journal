<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\GroupSliceTable;
use App\Engine\Domains\RecordTally;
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
     * The records the filter leaves that changed last, at most this many, the last first; empty where the source cannot
     * say.
     *
     * @param  int  $most
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return list<TRecord&Model>
     */
    public function lastChanged(int $most, callable $filter): array;

    /**
     * How many records the filter leaves; none where the source cannot say.
     *
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return Option<int>
     */
    public function count(callable $filter): Option;

    /**
     * The query of the records, to work something else out about them; none where the source reads no query.
     *
     * @return Option<Builder<covariant Model>>
     */
    public function records(): Option;

    /**
     * The column with the actor each record belongs to; none for records that belong to nobody in particular.
     *
     * @return Option<literal-string>
     */
    public function ownerColumn(): Option;

    /**
     * How many records the filter leaves for each combination of values in the columns; none where the source cannot say.
     *
     * @param  list<literal-string>  $columns
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return list<RecordTally>
     */
    public function tallies(array $columns, callable $filter): array;

    /**
     * The records the filter leaves in each of the slices, by the number of their group; an empty list
     * for a group without any.
     *
     * @param  GroupSliceTable  $slices
     * @param  callable(Builder<covariant Model>): void  $filter
     * @return array<int, list<TRecord&Model>>
     */
    public function firstOfEach(GroupSliceTable $slices, callable $filter): array;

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
