<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;

/**
 * The five reads of a ResourceApi, from the query of the domain's root and the start of its filters.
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
     * @param  TFilters|Option<TFilters>|null  $filters
     * @return Option<TRecord>
     */
    #[Override]
    public function find(string $id, ResourceFilters|Option|null $filters = null): Option
    {
        return $this->recordsWith(Option::ensure($filters))->whereKey($id)->option()->map(self::recordOf(...));
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $id
     * @param  TFilters|Option<TFilters>|null  $filters
     * @return TRecord
     */
    #[Override]
    public function findOrFail(string $id, ResourceFilters|Option|null $filters = null): ApiRecord
    {
        $model = $this->recordsWith(Option::ensure($filters))->findOrFail($id);

        return self::recordOf($model);
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $id
     * @param  TFilters|Option<TFilters>|null  $filters
     * @return bool
     */
    #[Override]
    public function exists(string $id, ResourceFilters|Option|null $filters = null): bool
    {
        return $this->recordsWith(Option::ensure($filters))->whereKey($id)->exists();
    }

    /**
     * {@inheritDoc}
     *
     * @param  TFilters|string|list<string>  $selection
     * @param  string|list<string>  ...$ids
     * @return Collection<string, covariant TRecord>
     */
    #[Override]
    public function findMany(ResourceFilters|string|array $selection, string|array ...$ids): Collection
    {
        $filters = $this->filtersOf($selection, $ids);

        $this->assertFittingFilters($filters);

        return $filters->recordsOf($this->records())->map(self::recordOf(...));
    }

    /**
     * {@inheritDoc}
     *
     * @param  int  $size
     * @param  TFilters  $filters
     * @return LengthAwarePaginator<int, covariant TRecord>
     */
    #[Override]
    public function paginate(int $size, ResourceFilters $filters): LengthAwarePaginator
    {
        return $this->recordsWith(new Some($filters))->paginate($size)->through(self::recordOf(...));
    }

    /**
     * The query of the records that fit the filters; refused for the filters of another kind of record.
     *
     * @param  Option<TFilters>  $filters
     * @return ModelQuery<TModel>
     */
    private function recordsWith(Option $filters = new None()): ModelQuery
    {
        $chain = $filters->getOrCall($this->unfiltered(...));

        $this->assertFittingFilters($chain);

        return $chain->applyTo($this->records());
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
     * The filters given, or those that keep the ids given; refused for both at once.
     *
     * @param  TFilters|string|list<string>  $selection
     * @param  array<array-key, string|list<string>>  $ids
     * @return TFilters
     */
    private function filtersOf(ResourceFilters|string|array $selection, array $ids): ResourceFilters
    {
        if (! $selection instanceof ResourceFilters) {
            return $this->unfiltered()->only($selection, ...array_values($ids));
        }

        if ($ids !== []) {
            throw InvalidSelection::idsBesideFilters();
        }

        return $selection;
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
