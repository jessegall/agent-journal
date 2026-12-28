<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Search\Attributes\FoundFirst;
use App\Engine\Search\Attributes\FoundLast;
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
     * How many records hold the words where the query looks, up to its limit. What is searched beside the records is
     * not counted.
     */
    public function countRecords(SearchQuery $query): int
    {
        if (Option::fromValue(trim($query->words))->isEmpty()) {
            return 0;
        }

        $searches = $this->searches();

        $requested = $query->type
            ->map(static fn (string $type): array => array_intersect_key($searches, [$type => true]))
            ->getOrElse($searches);

        $count = 0;

        foreach ($requested as $search) {
            $count += $search->count($query);

            if ($count >= $query->limit) {
                return $query->limit;
            }
        }

        return $count;
    }

    /**
     * The records the searches find: those that are found before all else, then those whose name holds the words, each sort
     * of record in turn, so that many of one sort leave room for the others.
     *
     * @param  array<array-key, ModelSearch<*>>  $searches
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    private static function hitsOf(array $searches, SearchQuery $query): array
    {
        $first = [];
        $ranks = [];

        foreach ($searches as $type => $search) {
            foreach ($search->find($query) as $hit) {
                if ($search->isFoundFirst($hit) && count($first) < FoundFirst::LIMIT) {
                    $first[] = $hit;
                } else {
                    $ranks[$search->rankOf($hit)][$type][] = $hit;
                }
            }
        }

        ksort($ranks);

        return array_merge($first, ...array_values(array_map(self::inTurn(...), $ranks)));
    }

    /**
     * The hits of several sorts of record: the first of each, then the second of each, and on.
     *
     * @param  array<array-key, non-empty-list<SearchHit>>  $hitsByType
     * @return list<SearchHit>
     */
    private static function inTurn(array $hitsByType): array
    {
        $rounds = [];

        foreach ($hitsByType as $hits) {
            foreach ($hits as $place => $hit) {
                $rounds[$place][] = $hit;
            }
        }

        ksort($rounds);

        return array_merge(...$rounds);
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
                $model->hasAttribute(FoundLast::class),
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
