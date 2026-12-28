<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ResultFormat;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives a light record of each record that fits the filters, by its id: a few columns of a heavy one. The format of a
 * domain names its columns itself; who asks for it cannot.
 *
 * @template TModel of Model
 * @template TRecord of object
 *
 * @implements ResultFormat<Collection<string, TRecord>>
 */
abstract readonly class LightRecords implements ResultFormat
{
    /**
     * The columns it reads, the id among them.
     *
     * @return list<string>
     */
    abstract protected function columns(): array;

    /**
     * The light record of a model read with only those columns.
     *
     * @param  TModel  $model
     * @return TRecord
     */
    abstract protected function lightRecordOf(Model $model): object;

    /**
     * {@inheritDoc}
     *
     * @return Collection<string, TRecord>
     */
    #[Override]
    final public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        $filters->assertLoadsNothing();

        /**
         * @var Collection<string, TModel> $models
         */
        $models = $filters->everyRecordOf($query->select($this->columns()));

        return $models->map($this->lightRecordOf(...));
    }
}
