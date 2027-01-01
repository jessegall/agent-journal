<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Dto\OwnerFacts;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Contracts\SearchedPart;
use App\Engine\Search\Contracts\SearchLimitedRecord;
use App\Engine\Search\Dto\FoundText;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Dto\SearchWriting;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\Relation;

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
        return $this->hitsIn($this->attributesIn($query), $query->limit, $query, $facts);
    }

    /**
     * The records that hold the words in themselves or in parts shown with them, as hits, at most as many.
     *
     * @param  SearchQuery  $query
     * @param  int  $most
     * @param  Option<OwnerFacts>  $facts
     * @return list<SearchHit>
     */
    public function findInRecords(SearchQuery $query, int $most, Option $facts = new None()): array
    {
        $attributes = array_values(array_intersect($this->attributesIn($query), $this->attributesOfRecords()));

        return $this->hitsIn($attributes, $most, $query, $facts);
    }

    /**
     * The records that hold the words in one of the attributes, as hits.
     *
     * @param  list<string>  $attributes
     * @param  int  $most
     * @param  SearchQuery  $query
     * @param  Option<OwnerFacts>  $facts
     * @return list<SearchHit>
     */
    private function hitsIn(array $attributes, int $most, SearchQuery $query, Option $facts = new None()): array
    {
        $matches = new SearchMatchReader($query->terms(), $attributes);

        return $this->recordsOf($query, $attributes, $matches, $most, $facts)
            ->map(fn (RootModel&SearchableRecord $record): SearchHit => $record
                ->searchHit()
                ->withFoundAs($this->foundAs)
                ->withMatches($matches->matchesIn($record), $this->attributes[0])
                ->withScore($matches->scoreOf($record))
                ->withPartCount($matches->partCountIn($record)))
            ->values()
            ->all();
    }

    /**
     * The attributes of the records themselves and of the parts inside them that a search shows with their record.
     *
     * @return list<string>
     */
    public function attributesOfRecords(): array
    {
        $ofParts = array_filter($this->attributes, $this->isOfSearchedPart(...));

        return array_values(array_diff($this->attributes, $ofParts));
    }

    /**
     * The parts that a search shows by themselves, such as messages, that hold the words in the records the query may
     * see: those that hold the most words first when they are ranked, else the newest.
     *
     * @param  SearchQuery  $query
     * @param  int  $most
     * @param  Option<OwnerFacts>  $facts
     * @return list<FoundText>
     */
    public function partsFound(SearchQuery $query, int $most, Option $facts = new None()): array
    {
        $found = [];

        foreach (array_filter($this->attributesIn($query), $this->isOfSearchedPart(...)) as $attribute) {
            [$relation, $column] = explode('.', $attribute, 2);

            array_push($found, ...$this->partsIn($relation, $column, $query, $most, $facts));
        }

        return $found;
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
     * @param  int  $most
     * @param  Option<OwnerFacts>  $facts
     * @return Collection<int, TModel>
     */
    private function recordsOf(
        SearchQuery $query,
        array $attributes,
        SearchMatchReader $matches,
        int $most,
        Option $facts = new None(),
    ): Collection {
        $records = $this->queryOf($query, $attributes, $facts)->limit($most)->get();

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
        $terms = $query->terms();
        $found = $this->visibleOf($query, $facts);

        $found->scopes(['holdingTerms' => [$attributes, $terms]]);

        // Within a period the newest stands first, whatever its name holds.
        if ($terms->isWithinPeriod()) {
            $found->latest('id');
        } else {
            $found->scopes(['namedFirst' => [$query->words]]);
        }

        return $found;
    }

    /**
     * Asks for the records the viewer may see, of those the query looks in.
     *
     * @param  SearchQuery  $query
     * @param  Option<OwnerFacts>  $facts
     * @return ModelQuery<TModel>
     */
    private function visibleOf(SearchQuery $query, Option $facts = new None()): ModelQuery
    {
        /**
         * @var ModelQuery<TModel> $found
         */
        $found = $this->model::searchedQuery();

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

    /**
     * Whether the attribute is one of parts that a search shows by themselves.
     */
    private function isOfSearchedPart(string $attribute): bool
    {
        $relation = strstr($attribute, '.', before_needle: true);

        return $relation !== false && $this->relationOf($relation)->getRelated() instanceof SearchedPart;
    }

    /**
     * The relation of the model to its parts, without the constraints of one record.
     *
     * @param  string  $relation
     * @return HasOneOrMany<Model, Model, mixed>
     */
    private function relationOf(string $relation): HasOneOrMany
    {
        /**
         * @var HasOneOrMany<Model, Model, mixed> $parts
         */
        $parts = Relation::noConstraints(fn (): Relation => new $this->model()->{$relation}());

        return $parts;
    }

    /**
     * The parts of one relation that hold the words in the records the query may see.
     *
     * @param  string  $relation
     * @param  string  $column
     * @param  SearchQuery  $query
     * @param  int  $most
     * @param  Option<OwnerFacts>  $facts
     * @return list<FoundText>
     */
    private function partsIn(
        string $relation,
        string $column,
        SearchQuery $query,
        int $most,
        Option $facts = new None(),
    ): array
    {
        $terms = $query->terms();
        $parts = $this->relationOf($relation);
        $foreignKey = $parts->getForeignKeyName();
        $visible = $this->visibleOf($query, $facts)->select(new $this->model()->getQualifiedKeyName());
        $found = $parts->getQuery()->reorder()->whereIn($parts->getQualifiedForeignKeyName(), $visible);

        $terms->limit($found, $parts->getRelated(), [$column]);

        if ($terms->isRanked()) {
            [$score, $bindings] = $terms->scoreOf($found->getQuery()->getGrammar(), [$column]);

            $found->orderByRaw("{$score} desc", $bindings);
        }

        /**
         * @var Collection<int, Model&SearchedPart> $rows
         */
        $rows = $found->latest('id')->limit($most)->get();

        $ids = $rows->pluck($foreignKey)->unique()->values()->all();

        $records = $this->visibleOf($query, $facts)->whereKey($ids)->get()->keyBy(
            static fn (RootModel $record): string => (string) $record->getKey(),
        );

        return array_values(array_map(
            fn (Model $part): FoundText => $this->textIn($records[$part->getAttribute($foreignKey)], $part, $column, $query),
            $rows->all(),
        ));
    }

    /**
     * One part that holds the words, with the record it stands in.
     *
     * @param  RootModel&SearchableRecord  $record
     * @param  Model&SearchedPart  $part
     * @param  string  $column
     * @param  SearchQuery  $query
     * @return FoundText
     */
    private function textIn(RootModel $record, Model $part, string $column, SearchQuery $query): FoundText
    {
        $terms = $query->terms();
        $text = (string) $part->getAttribute($column);
        $searched = $part->searchPart();
        $writing = new SearchWriting(new Some($searched->writerId), $searched->writtenAt);
        $match = new SearchMatch($column, 1, $terms->around($text), new None(), new Some($searched), new Some($writing));
        $hit = $record->searchHit()->withFoundAs($this->foundAs);

        return new FoundText($hit, $match, count($terms->heldIn($text)));
    }
}
