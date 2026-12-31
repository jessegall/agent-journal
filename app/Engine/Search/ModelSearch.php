<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Dto\OwnerFacts;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchLimitedRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Dto\SearchQuery;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection;

/**
 * The search of one model, in every attribute the model says is searched, those of the parts inside its records included.
 *
 * @template TModel of RootModel&SearchableRecord
 */
#[ReadsWholeTable('the search looks for words anywhere in a text, which a plain index cannot start at')]
final readonly class ModelSearch
{
    /**
     * @param  class-string<TModel>  $model
     * @param  non-empty-list<string>  $attributes  the attributes that are searched, the one that names the record first
     * @param  RecordOwnerFilter  $owners
     * @param  bool  $isLeading  whether its records are found before all else when their name holds the words
     * @param  bool  $isTrailing  whether its records are found after those of the others
     * @param  Option<FoundAs>  $foundAs  what the search shows its records as
     */
    public function __construct(
        private string $model,
        public array $attributes,
        private RecordOwnerFilter $owners,
        private bool $isLeading = false,
        private bool $isTrailing = false,
        private Option $foundAs = new None(),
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
        return 2 * (int) $this->isTrailing + (int) ! $hit->isNamed;
    }

    /**
     * The records that hold the words where the query looks, as hits.
     *
     * @param  SearchQuery  $query
     * @param  Option<OwnerFacts>  $facts
     * @return list<SearchHit>
     */
    public function find(SearchQuery $query, Option $facts = new None()): array
    {
        $attributes = $this->attributesIn($query);
        $matches = new SearchMatchReader($query->words, $attributes);

        return $this->recordsOf($query, $attributes, $matches, $facts)
            ->map(fn (RootModel&SearchableRecord $record): SearchHit => $record
                ->searchHit()
                ->withFoundAs($this->foundAs)
                ->withMatches($matches->matchesIn($record), $this->attributes[0])
                ->withPartCount($matches->partCountIn($record)))
            ->values()
            ->all();
    }

    /**
     * How many records hold the words where the query looks, up to its limit.
     *
     * @param  SearchQuery  $query
     * @param  Option<OwnerFacts>  $facts
     * @return int
     */
    public function count(SearchQuery $query, Option $facts = new None()): int
    {
        $keyName = new $this->model()->getKeyName();

        $found = $this->queryOf($query, $this->attributesIn($query), $facts)->reorder()->select($keyName)
            ->limit($query->limit);

        $sub = $found->toBase();

        return $sub->newQuery()->fromSub($sub, 'found')->count();
    }

    /**
     * The attributes the query looks in: the one it names, or every one that is searched.
     *
     * @param  SearchQuery  $query
     * @return list<string>
     */
    private function attributesIn(SearchQuery $query): array
    {
        return $query->attribute
            ->map(static fn (string $attribute): array => [$attribute])
            ->getOrElse($this->attributes);
    }

    /**
     * The records that hold the words in one of the attributes, those whose name holds them first, with the parts that
     * hold them loaded.
     *
     * @param  SearchQuery  $query
     * @param  list<string>  $attributes
     * @param  SearchMatchReader  $matches
     * @param  Option<OwnerFacts>  $facts
     * @return Collection<int, TModel>
     */
    private function recordsOf(
        SearchQuery $query,
        array $attributes,
        SearchMatchReader $matches,
        Option $facts = new None(),
    ): Collection {
        $records = $this->queryOf($query, $attributes, $facts)->limit($query->limit)->get();

        $matches->countParts($records);

        return $records->load($matches->loadedSections($records->count()));
    }

    /**
     * Asks for the records that hold the words in one of the attributes and that the viewer may see, the ones named by
     * the words first.
     *
     * @param  SearchQuery  $query
     * @param  list<string>  $attributes
     * @param  Option<OwnerFacts>  $facts
     * @return ModelQuery<TModel>
     */
    private function queryOf(SearchQuery $query, array $attributes, Option $facts = new None()): ModelQuery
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

            $permissions = Container::getInstance()->make(UserPermissions::class);

            $query->viewer->forAll($permissions->limitToViewer($private, $this->model, ?));
        }

        if (is_a($this->model, SearchLimitedRecord::class, true)) {
            /**
             * @var ModelQuery<SearchLimitedRecord&TModel> $limited
             */
            $limited = $found;

            $query->viewer->forAll($this->model::limitSearch($limited, ?));
        }

        foreach ($query->viewer as $viewer) {
            foreach ($query->owner as $owner) {
                $this->owners->limit($found, $owner, $viewer->actorId(), $facts);
            }
        }

        return $found;
    }
}
