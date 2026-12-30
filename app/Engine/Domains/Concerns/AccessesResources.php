<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\Paginated;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;

/**
 * The finds of a ResourceApi, from the query of the domain's root and the start of its filters.
 *
 * @template TModel of RootModel&ApiRecordProvider<TRecord>
 * @template TRecord of ApiRecord
 * @template TFilters of ResourceFilters<TModel>
 */
trait AccessesResources
{
    /**
     * The query of every record the API may give.
     *
     * @return ModelQuery<TModel>
     */
    abstract private function records(): ModelQuery;

    /**
     * The chain of filters that leaves nothing out.
     *
     * @return TFilters
     */
    abstract private function unfiltered(): ResourceFilters;

    /**
     * {@inheritDoc}
     *
     * @param  string  $id
     * @return Option<TRecord>
     */
    #[Override]
    public function findById(string $id): Option
    {
        return $this->records()->whereKey($id)->option()->map(self::recordOf(...));
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $id
     * @return TRecord
     */
    #[Override]
    public function findOrFailById(string $id): ApiRecord
    {
        $record = $this->records()->findOrFail($id);

        return self::recordOf($record);
    }

    /**
     * {@inheritDoc}
     *
     * @param  list<string>  $ids
     * @return Collection<string, covariant TRecord>
     */
    #[Override]
    public function findManyById(array $ids): Collection
    {
        $found = new Collection();

        foreach (array_chunk($ids, QueryLimit::RECORD_LIMIT) as $part) {
            $found = $found->union($this->findMany($this->unfiltered()->only($part)));
        }

        return $found;
    }

    /**
     * {@inheritDoc}
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  TFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant TRecord> : ($format is Paginated ? LengthAwarePaginator<int, covariant TRecord> : TResult))
     */
    #[Override]
    public function findMany(
        ResourceFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        $this->assertFittingFilters($filters);

        return $format->read($filters, $this->records(), self::recordOf(...));
    }

    /**
     * {@inheritDoc}
     *
     * @param  TFilters  $filters
     * @return Option<TRecord>
     */
    #[Override]
    public function findFirst(ResourceFilters $filters): Option
    {
        return Option::fromValue($this->findMany($filters->limit(1))->first());
    }

    /**
     * {@inheritDoc}
     *
     * @param  TFilters  $filters
     * @return bool
     */
    #[Override]
    public function exists(ResourceFilters $filters): bool
    {
        $this->assertFittingFilters($filters);

        return $filters->matchesAnyOf($this->records());
    }

    /**
     * Refuses the filters of another kind of record.
     *
     * @param  ResourceFilters<TModel>  $filters
     * @return void
     */
    private function assertFittingFilters(ResourceFilters $filters): void
    {
        if ($filters::class !== $this->unfiltered()::class) {
            throw InvalidSelection::ofAnotherRecord();
        }
    }

    /**
     * The record of the model.
     *
     * @param  TModel  $model
     * @return TRecord
     */
    private static function recordOf(RootModel&ApiRecordProvider $model): ApiRecord
    {
        return $model->asResource();
    }
}
