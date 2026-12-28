<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Dto\SearchQuery;
use Illuminate\Database\Eloquent\Collection;

/**
 * The search of one model, in every attribute the model says is searched, those of the parts inside its records included.
 *
 * @template TModel of RootModel&SearchableRecord
 */
final readonly class ModelSearch
{
    /**
     * @param  class-string<TModel>  $model
     * @param  non-empty-list<string>  $attributes  the attributes that are searched, the one that names the record first
     * @param  RecordOwnerFilter  $owners
     * @param  bool  $isLeading  whether its records are found before all else when their name holds the words
     * @param  bool  $isTrailing  whether its records are found after those of the others
     */
    public function __construct(
        private string $model,
        public array $attributes,
        private RecordOwnerFilter $owners,
        private bool $isLeading = false,
        private bool $isTrailing = false,
    ) {}

    /**
     * Whether the hit stands before all else a search finds.
     */
    public function isFoundFirst(SearchHit $hit): bool
    {
        return $this->isLeading && $hit->isNamed;
    }

    /**
     * The place of the hit among those of all models: one named by the words stands before one that holds them in its
     * text, and of both kinds a record that is found last stands behind.
     */
    public function rankOf(SearchHit $hit): int
    {
        return 2 * (int) ! $hit->isNamed + (int) $this->isTrailing;
    }

    /**
     * The records that hold the words where the query looks, as hits.
     *
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    public function find(SearchQuery $query): array
    {
        $attributes = $query->attribute
            ->map(static fn (string $attribute): array => [$attribute])
            ->getOrElse($this->attributes);

        $matches = new SearchMatchReader($query->words, $attributes);

        return $this->recordsOf($query, $attributes, $matches)
            ->map(fn (RootModel&SearchableRecord $record): SearchHit => $record
                ->searchHit()
                ->withMatches($matches->matchesIn($record), $this->attributes[0])
                ->withPartCount($matches->partCountIn($record)))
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
        /**
         * @var ModelQuery<TModel> $found
         */
        $found = $this->model::searchedQuery()->scopes([
            'holdingWordsIn' => [$attributes, $query->words],
            'namedFirst' => [$query->words],
        ]);

        foreach ($query->recordId as $recordId) {
            $found->whereKey($recordId);
        }

        if (is_a($this->model, PrivateRecord::class, true)) {
            /**
             * @var ModelQuery<PrivateRecord&TModel> $private
             */
            $private = $found;

            $query->viewer->forAll($this->model::limitToViewer($private, ?));
        }

        foreach ($query->viewer as $viewer) {
            foreach ($query->owner as $owner) {
                $this->owners->limit($found, $owner, $viewer->actorId());
            }
        }

        $records = $found->limit($query->limit)->get();
        $sections = $matches->loadedSections($records->count());

        return $records->load($sections)->loadCount($sections);
    }
}
