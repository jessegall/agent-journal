<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Enums\SearchMatching;
use App\Engine\Search\Exceptions\SearchRefused;
use Carbon\CarbonImmutable;

/**
 * What to look for, and where: everywhere, in one type of record, in one attribute of it or inside one record.
 */
final class SearchQuery extends JournalDto
{
    /**
     * @param  string  $words
     * @param  int  $limit  the most hits to give
     * @param  Option<string>  $type  the type of record to look in, such as document
     * @param  Option<string>  $attribute  the attribute to look in, such as title or messages.body
     * @param  Option<string>  $recordId  the one record of the type to look inside
     * @param  Option<Actor>  $viewer  the user who looks, who finds no record that belongs to others; none to look in all
     * @param  Option<OwnerChoice>  $owner  the owners the viewer looks for; none for everybody
     * @param  SearchMatching  $matching  how the words have to stand in a text
     * @param  Option<list<string>>  $writerIds  the actors whose texts count; none for everybody
     * @param  Option<CarbonImmutable>  $after  the first moment whose texts count
     * @param  Option<CarbonImmutable>  $before  the last moment whose texts count
     * @param  Option<list<string>>  $leftOutWriterIds  the actors whose texts do not count
     */
    public function __construct(
        public readonly string $words,
        public readonly int $limit,
        public readonly Option $type = new None(),
        public readonly Option $attribute = new None(),
        public readonly Option $recordId = new None(),
        public readonly Option $viewer = new None(),
        public readonly Option $owner = new None(),
        public readonly SearchMatching $matching = SearchMatching::Phrase,
        public readonly Option $writerIds = new None(),
        public readonly Option $after = new None(),
        public readonly Option $before = new None(),
        public readonly Option $leftOutWriterIds = new None(),
    ) {}

    /**
     * What is looked for, and whose texts of which period count.
     */
    public function terms(): SearchTerms
    {
        return new SearchTerms(
            $this->words,
            $this->matching,
            $this->writerIds,
            $this->after,
            $this->before,
            $this->leftOutWriterIds,
        );
    }

    /**
     * The same search inside one record.
     */
    public function within(RecordReference $record): self
    {
        return clone ($this, [
            'type' => new Some($record->type),
            'recordId' => new Some($record->id),
            'owner' => new None(),
        ]);
    }

    /**
     * The same search with that many hits at most.
     */
    public function atMost(int $limit): self
    {
        return clone ($this, ['limit' => $limit]);
    }

    /**
     * The same search with the viewer used for its visibility checks.
     *
     * @param  Option<Actor>  $viewer
     * @return self
     */
    public function withViewer(Option $viewer): self
    {
        return clone ($this, ['viewer' => $viewer]);
    }

    /**
     * The same search in the records of everybody the viewer may read, with that many hits at most.
     */
    public function amongAll(int $limit): self
    {
        return clone ($this, [
            'owner' => new None(),
            'limit' => $limit,
        ]);
    }

    /**
     * Refuses a type that is not searched, and an attribute its type does not have.
     *
     * @param  array<string, list<string>>  $attributes
     * @return void
     */
    public function assertWithin(array $attributes): void
    {
        foreach ($this->attribute as $attribute) {
            $type = $this->type->getOrThrow(SearchRefused::attributeWithoutType($attribute));
            $offered = self::searchedAttributesOf($type, $attributes);

            if (! in_array($attribute, $offered, true)) {
                throw SearchRefused::unknownAttribute($type, $attribute, $offered);
            }
        }

        foreach ($this->type as $type) {
            self::searchedAttributesOf($type, $attributes);
        }
    }

    /**
     * The attributes that are searched of the type; refused for a type that is not searched.
     *
     * @param  string  $type
     * @param  array<string, list<string>>  $attributes
     * @return list<string>
     */
    private static function searchedAttributesOf(string $type, array $attributes): array
    {
        return Option::fromArraysValue($attributes, $type)
            ->getOrThrow(SearchRefused::unknownType($type, array_keys($attributes)));
    }
}
