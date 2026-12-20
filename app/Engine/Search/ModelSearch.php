<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\Dto\SearchQuery;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The search of one model, in every attribute the model says is searched, those of the parts inside its records included.
 *
 * @template TModel of RootModel&SearchableRecord
 */
final readonly class ModelSearch implements SearchProvider
{
    /**
     * @param  class-string<TModel>  $model
     */
    public function __construct(private string $model) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attributes(): array
    {
        return [new $this->model()->getMorphClass() => $this->model::searchedAttributes()];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function search(SearchQuery $query): array
    {
        $searched = $this->model::searchedAttributes();
        $attributes = $query->attribute->map(static fn (string $attribute): array => [$attribute])->getOrElse($searched);
        $matches = new SearchMatchReader($query->words, $attributes);

        return $this->recordsOf($query, $attributes, $matches)
            ->map(static fn (RootModel&SearchableRecord $record): SearchHit => $record
                ->searchHit()
                ->withMatches($matches->matchesIn($record), $searched[0]))
            ->values()
            ->all();
    }

    /**
     * The records that hold the words in one of the attributes, those whose name holds them first, with the parts that
     * hold them loaded.
     *
     * @param  SearchQuery  $query
     * @param  list<string>  $attributes
     * @param  SearchMatchReader  $matches
     * @return Collection<int, TModel>
     */
    private function recordsOf(SearchQuery $query, array $attributes, SearchMatchReader $matches): Collection
    {
        /** @var ModelQuery<TModel> $found */
        $found = $this->model::offeredQuery()->scopes([
            'holdingWordsIn' => [$attributes, $query->words],
            'namedFirst' => [$query->words],
        ]);

        foreach ($query->recordId as $recordId) {
            $found->whereKey($recordId);
        }

        return $found->limit($query->limit)->get()->load($matches->loadedParts());
    }
}
