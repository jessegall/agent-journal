<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The API of a domain whose records other domains look up: the same five reads for every such domain.
 *
 * @template TRecord of ApiRecord
 * @template TFilters of ResourceFilters
 */
interface ResourceApi extends DomainApi
{
    /**
     * The record with the id that fits the filters; none when there is none.
     *
     * @param  string  $id
     * @param  TFilters|Option<TFilters>|null  $filters
     * @return Option<TRecord>
     */
    public function find(string $id, ResourceFilters|Option|null $filters = null): Option;

    /**
     * The record with the id that fits the filters.
     *
     * @param  string  $id
     * @param  TFilters|Option<TFilters>|null  $filters
     * @return TRecord
     *
     * @throws ModelNotFoundException when there is none
     */
    public function findOrFail(string $id, ResourceFilters|Option|null $filters = null): ApiRecord;

    /**
     * Whether there is a record with the id that fits the filters.
     *
     * @param  string  $id
     * @param  TFilters|Option<TFilters>|null  $filters
     * @return bool
     */
    public function exists(string $id, ResourceFilters|Option|null $filters = null): bool;

    /**
     * The records with the ids, or those that fit the filters, by their id and in the order of the ids.
     *
     * @param  TFilters|string|list<string>  $selection
     * @param  string|list<string>  ...$ids
     * @return Collection<string, covariant TRecord>
     */
    public function findMany(ResourceFilters|string|array $selection, string|array ...$ids): Collection;

    /**
     * One page of the records that fit the filters.
     *
     * @param  int  $size
     * @param  TFilters  $filters
     * @return LengthAwarePaginator<int, covariant TRecord>
     */
    public function paginate(int $size, ResourceFilters $filters): LengthAwarePaginator;
}
