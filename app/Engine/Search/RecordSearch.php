<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Search\Contracts\SearchProvider;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Searches the records of one model by their words. A domain names its records and how one record shows as a hit.
 *
 * @template TModel of RootModel
 */
abstract readonly class RecordSearch implements SearchProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function search(string $words, int $limit): array
    {
        return $this->matching($words)->limit($limit)->get()->map($this->hitOf(...))->values()->all();
    }

    /**
     * The records that hold the words.
     *
     * @param  string  $words
     * @return ModelQuery<TModel>
     */
    abstract protected function matching(string $words): ModelQuery;

    /**
     * How one record shows among the results.
     *
     * @param  TModel  $record
     * @return SearchHit
     */
    abstract protected function hitOf(Model $record): SearchHit;
}
