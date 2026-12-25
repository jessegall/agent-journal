<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Search\Attributes\FoundFirst;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Contracts\SearchSource;
use App\Engine\Search\Dto\SearchQuery;

/**
 * Search across every searchable model of the running domains, the records named by the words first.
 */
final readonly class Search
{
    public function __construct(private Journal $journal, private RecordOwnerFilter $owners) {}

    /**
     * The records that hold the words where the query looks, those whose name holds them first, in the order of the domains.
     *
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    public function find(SearchQuery $query): array
    {
        $searches = $this->searches();

        $query->assertWithin(self::attributesOf($searches));

        if (Option::fromValue(trim($query->words))->isEmpty()) {
            return [];
        }

        $requested = $query->type->map(static fn (string $type): array => [$searches[$type]])->getOrElse($searches);

        return array_slice(self::hitsOf($requested, $query), 0, $query->limit);
    }

    /**
     * What the journal has that holds the words where the query looks: its records, then what is searched beside them, such
     * as the help.
     *
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    public function findEverywhere(SearchQuery $query): array
    {
        $query->assertWithin($this->attributes());

        $sources = $this->sources();
        $requested = $query->type->flatMap(Option::fromArraysValue($sources, ?));

        if ($requested->isDefined()) {
            return array_slice($requested->get()->find($query), 0, $query->limit);
        }

        $records = $this->find($query);

        if ($query->type->isDefined()) {
            return $records;
        }

        $others = array_map(static fn (SearchSource $source): array => $source->find($query), array_values($sources));

        return array_slice([...$records, ...array_merge(...$others)], 0, $query->limit);
    }

    /**
     * The records the searches find: those that are found before all else, then those whose name holds the words.
     *
     * @param  array<array-key, ModelSearch<*>>  $searches
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    private static function hitsOf(array $searches, SearchQuery $query): array
    {
        $first = [];
        $others = [];

        foreach ($searches as $search) {
            $hits = $search->find($query);
            $leading = array_slice(array_filter($hits, $search->isFoundFirst(...)), 0, FoundFirst::LIMIT);

            array_push($first, ...$leading);
            array_push($others, ...array_filter($hits, static fn (SearchHit $hit): bool => ! in_array($hit, $leading, true)));
        }

        usort($others, static fn (SearchHit $one, SearchHit $other): int => $other->isNamed <=> $one->isNamed);

        return [...$first, ...$others];
    }

    /**
     * The attributes that can be searched, by the type of their record or by the name of what is searched beside those.
     *
     * @return array<string, list<string>>
     */
    public function attributes(): array
    {
        $ofSources = array_map(static fn (SearchSource $source): array => $source->attributes(), $this->sources());

        return [...self::attributesOf($this->searches()), ...$ofSources];
    }

    /**
     * What is searched beside the records, by the word that names it.
     *
     * @return array<string, SearchSource>
     */
    private function sources(): array
    {
        $sources = [];

        foreach ($this->journal->extensions()->implementing(SearchSource::class)->make() as $source) {
            $sources[$source->type()] = $source;
        }

        return $sources;
    }

    /**
     * The search of every model that says what is searched of it, by the type of its record.
     *
     * @return array<string, ModelSearch<*>>
     */
    private function searches(): array
    {
        $searches = [];

        $models = $this->journal->models()
            ->withAttribute(Searchable::class)
            ->implementing(RootModel::class)
            ->implementing(SearchableRecord::class);

        foreach ($models->all() as $model) {
            $attributes = $model->attribute(Searchable::class)->attributes;

            $searches[$model->recordType->get()] = new ModelSearch(
                $model->name,
                $attributes,
                $this->owners,
                $model->hasAttribute(FoundFirst::class),
            );
        }

        return $searches;
    }

    /**
     * The attributes each search looks in, by the type of their record.
     *
     * @param  array<string, ModelSearch<*>>  $searches
     * @return array<string, list<string>>
     */
    private static function attributesOf(array $searches): array
    {
        return array_map(static fn (ModelSearch $search): array => $search->attributes, $searches);
    }
}
