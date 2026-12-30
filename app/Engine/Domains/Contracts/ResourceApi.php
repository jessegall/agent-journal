<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\ById;
use App\Engine\Domains\Paginated;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The API of a domain whose records other domains look up: the same four finds for every such domain. A find by id takes
 * no filters, and every other read is a chain of filters.
 *
 * @template TRecord of ApiRecord
 * @template TFilters of ResourceFilters
 */
interface ResourceApi extends DomainApi
{
    /**
     * The record with the id; none when there is none.
     *
     * @param  string  $id
     * @return Option<TRecord>
     */
    public function findById(string $id): Option;

    /**
     * The record with the id.
     *
     * @param  string  $id
     * @return TRecord
     *
     * @throws ModelNotFoundException when there is none
     */
    public function findOrFailById(string $id): ApiRecord;

    /**
     * The records with the ids, by their id and in the order of the ids.
     *
     * @param  list<string>  $ids
     * @return Collection<string, covariant TRecord>
     */
    public function findManyById(array $ids): Collection;

    /**
     * The first record that fits the filters; none when none does.
     *
     * @param  TFilters  $filters
     * @return Option<TRecord>
     */
    public function findFirst(ResourceFilters $filters): Option;

    /**
     * The records that fit the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  TFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant TRecord> : ($format is Paginated ? LengthAwarePaginator<int, covariant TRecord> : TResult))
     */
    public function findMany(
        ResourceFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Whether at least one record fits the filters.
     *
     * @param  TFilters  $filters
     * @return bool
     */
    public function exists(ResourceFilters $filters): bool;
}
