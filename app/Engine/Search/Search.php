<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Dto\OwnerFacts;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\FoundFirst;
use App\Engine\Search\Attributes\FoundLast;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Contracts\SearchSource;
use App\Engine\Search\Dto\FoundByWords;
use App\Engine\Search\Dto\FoundText;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Dto\SearchWriting;
use Closure;

/**
 * Search across every searchable model of the running domains, the records named by the words first.
 */
final readonly class Search
{
    public function __construct(
        private Journal $journal,
        private RecordOwnerFilter $owners,
        private ActorUserReader $users,
    ) {}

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
        $viewed = $this->withViewer($query);

        $facts = $this->ownerFacts($viewed);
        $found = array_map(static fn (ModelSearch $search): array => $search->find($viewed, $facts), $requested);

        return array_slice(self::ordered($requested, $found, $viewed), 0, $viewed->limit);
    }

    /**
     * The records the words name and the texts inside records that hold them, up to the most texts. A record looked
     * inside names nothing: only its texts are found.
     *
     * @param  SearchQuery  $query
     * @param  int  $most
     * @return FoundByWords
     */
    public function findByWords(SearchQuery $query, int $most): FoundByWords
    {
        if (Option::fromValue(trim($query->words))->isEmpty()) {
            return new FoundByWords([], []);
        }

        $searches = $this->searches();

        $requested = $query->type
            ->map(static fn (string $type): array => array_intersect_key($searches, [$type => true]))
            ->getOrElse($searches);

        $viewed = $this->withViewer($query);
        $facts = $this->ownerFacts($viewed);
        $named = [];
        $texts = [];

        foreach ($requested as $type => $search) {
            $hits = $search->findInRecords($viewed, $most, $facts);

            foreach ($hits as $hit) {
                if (! $hit->isNamed) {
                    array_push($texts, ...self::textOf($hit, $viewed));
                }
            }

            $named[$type] = array_values(array_filter($hits, static fn (SearchHit $hit): bool => $hit->isNamed));

            array_push($texts, ...$search->partsFound($viewed, $most, $facts));
        }

        usort($texts, self::orderOf($viewed));

        $lines = $query->recordId->isDefined() ? [] : self::ordered($requested, $named, $viewed);

        return new FoundByWords(array_slice($lines, 0, $query->limit), array_slice($texts, 0, $most));
    }

    /**
     * The first text of the hit that is not a part shown by itself, as a row of its own.
     *
     * @param  SearchHit  $hit
     * @param  SearchQuery  $query
     * @return list<FoundText>
     */
    private static function textOf(SearchHit $hit, SearchQuery $query): array
    {
        $match = array_find($hit->matches, static fn (SearchMatch $match): bool => $match->part->isEmpty());

        if ($match === null) {
            return [];
        }

        return [new FoundText($hit, $match, $hit->score)];
    }

    /**
     * Puts the texts that hold the most words first when they are ranked, else the newest.
     *
     * @param  SearchQuery  $query
     * @return Closure(FoundText, FoundText): int
     */
    private static function orderOf(SearchQuery $query): Closure
    {
        $isRanked = $query->terms()->isRanked();

        return static function (FoundText $one, FoundText $other) use ($isRanked): int {
            $byScore = $isRanked ? $other->score <=> $one->score : 0;

            if ($byScore !== 0) {
                return $byScore;
            }

            return self::writtenAtOf($other) <=> self::writtenAtOf($one);
        };
    }

    /**
     * When the text was written, as a number to order by.
     */
    private static function writtenAtOf(FoundText $text): float
    {
        return $text->match->writing->map(static fn (SearchWriting $writing): float => $writing->writtenAt->getPreciseTimestamp())
            ->getOrElse(0.0);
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
            if ($query->terms()->isNarrowed()) {
                return [];
            }

            return array_slice($requested->get()->find($query), 0, $query->limit);
        }

        $records = $this->find($query);

        if ($query->type->isDefined()) {
            return $records;
        }

        // What is searched beside the records says neither who wrote it nor when.
        if ($query->terms()->isNarrowed()) {
            return $records;
        }

        return self::filledUp($records, array_values($sources), $query);
    }

    /**
     * The records, followed by what the sources find for the room the query has left, each asked only while there is
     * room.
     *
     * @param  list<SearchHit>  $records
     * @param  list<SearchSource>  $sources
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    private static function filledUp(array $records, array $sources, SearchQuery $query): array
    {
        $hits = $records;

        foreach ($sources as $source) {
            $room = $query->limit - count($hits);

            if ($room <= 0) {
                break;
            }

            array_push($hits, ...array_slice($source->find($query->atMost($room)), 0, $room));
        }

        return $hits;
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

        $viewed = $this->withViewer($query);

        $count = 0;
        $facts = $this->ownerFacts($viewed);

        foreach ($requested as $search) {
            $count += $search->count($viewed, $facts);

            if ($count >= $viewed->limit) {
                return $viewed->limit;
            }
        }

        return $count;
    }

    /**
     * Supplies one set of viewer facts to the visibility checks of every match.
     */
    private function withViewer(SearchQuery $query): SearchQuery
    {
        $viewer = $query->viewer->map($this->users->withUser(...));

        return $query->withViewer($viewer);
    }

    /**
     * The owner facts every record query in this search shares.
     *
     * @param  SearchQuery  $query
     * @return Option<OwnerFacts>
     */
    private function ownerFacts(SearchQuery $query): Option
    {
        foreach ($query->viewer as $viewer) {
            foreach ($query->owner as $owner) {
                $facts = $this->owners->factsFor($owner, $viewer->actorId());

                return new Some($facts);
            }
        }

        return new None();
    }

    /**
     * The records the searches find: those that are found before all else, then those whose name holds the words, each sort
     * of record in turn, so that many of one sort leave room for the others.
     *
     * @param  array<array-key, ModelSearch<*>>  $searches
     * @param  array<array-key, list<SearchHit>>  $found  the hits of each search, by its type
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    private static function ordered(array $searches, array $found, SearchQuery $query): array
    {
        $first = [];
        $ranks = [];

        foreach ($searches as $type => $search) {
            foreach ($found[$type] as $hit) {
                if ($search->isFoundFirst($hit) && count($first) < FoundFirst::LIMIT) {
                    $first[] = $hit;
                } else {
                    $ranks[$search->rankOf($hit)][$type][] = $hit;
                }
            }
        }

        ksort($ranks);

        $hits = array_merge($first, ...array_values(array_map(self::inTurn(...), $ranks)));

        if ($query->terms()->isRanked()) {
            usort($hits, static fn (SearchHit $one, SearchHit $other): int => $other->score <=> $one->score);
        }

        return $hits;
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
                self::foundAsOf($model),
            );
        }

        return $searches;
    }

    /**
     * What the search shows the records of the model as; none for a model that does not say.
     *
     * @param  JournalClass<*>  $model
     * @return Option<FoundAs>
     */
    private static function foundAsOf(JournalClass $model): Option
    {
        if (! $model->hasAttribute(FoundAs::class)) {
            return new None();
        }

        return new Some($model->attribute(FoundAs::class));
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
