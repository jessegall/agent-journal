<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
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
     * The records the searches find, those whose name holds the words first.
     *
     * @param  array<array-key, ModelSearch<*>>  $searches
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    private static function hitsOf(array $searches, SearchQuery $query): array
    {
        $hitsByModel = array_map(
            static fn (ModelSearch $search): array => $search->find($query),
            array_values($searches),
        );

        $hits = array_merge(...$hitsByModel);

        usort($hits, static fn (SearchHit $one, SearchHit $other): int => $other->isNamed <=> $one->isNamed);

        return $hits;
    }

    /**
     * The attributes that can be searched, by the type of their record.
     *
     * @return array<string, list<string>>
     */
    public function attributes(): array
    {
        return self::attributesOf($this->searches());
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

            $searches[$model->recordType->get()] = new ModelSearch($model->name, $attributes, $this->owners);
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
