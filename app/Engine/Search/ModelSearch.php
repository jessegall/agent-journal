<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Search\Contracts\SearchableRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The search of a model whose records hold the words in their own column and say themselves how they show.
 *
 * @template TModel of RootModel&SearchableRecord
 *
 * @extends RecordSearch<TModel>
 */
final readonly class ModelSearch extends RecordSearch
{
    /**
     * @param  class-string<TModel>  $model
     */
    public function __construct(private string $model) {}

    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return $this->model::query()->scopes(['containingWords' => [$words]]);
    }

    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return $record->searchHit();
    }
}
