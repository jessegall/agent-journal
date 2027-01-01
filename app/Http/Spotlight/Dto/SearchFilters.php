<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Enums\SearchMatching;
use Carbon\CarbonImmutable;

/**
 * The words typed into the search box and the filters chosen beside them.
 */
final class SearchFilters extends JournalDto
{
    /**
     * @param  string  $words
     * @param  SearchMatching  $matching
     * @param  Option<RecordReference>  $in  the one record looked inside
     * @param  Option<list<string>>  $writerIds  the actors whose texts count
     * @param  Option<list<string>>  $leftOutWriterIds  the actors whose texts do not count
     * @param  Option<CarbonImmutable>  $after
     * @param  Option<CarbonImmutable>  $before
     */
    public function __construct(
        public readonly string $words,
        public readonly SearchMatching $matching = SearchMatching::Phrase,
        public readonly Option $in = new None(),
        public readonly Option $writerIds = new None(),
        public readonly Option $leftOutWriterIds = new None(),
        public readonly Option $after = new None(),
        public readonly Option $before = new None(),
    ) {}

    /**
     * The search for the viewer, with at most that many records named by the words.
     *
     * @param  Option<Actor>  $viewer
     * @param  int  $limit
     * @return SearchQuery
     */
    public function query(Option $viewer, int $limit): SearchQuery
    {
        $query = new SearchQuery(
            $this->words,
            $limit,
            viewer: $viewer,
            matching: $this->matching,
            writerIds: $this->writerIds,
            after: $this->after,
            before: $this->before,
            leftOutWriterIds: $this->leftOutWriterIds,
        );

        return $this->in->map($query->within(...))->getOrElse($query);
    }

    /**
     * Whether any filter is chosen beside the words.
     */
    public function isNarrowed(): bool
    {
        return $this->isDated() || $this->isNarrowedBesideDate();
    }

    /**
     * Whether a filter other than the period is chosen.
     */
    public function isNarrowedBesideDate(): bool
    {
        return $this->matching->isNot(SearchMatching::Phrase)
            || $this->in->isDefined()
            || $this->writerIds->isDefined()
            || $this->leftOutWriterIds->isDefined();
    }

    /**
     * Whether a period is chosen.
     */
    public function isDated(): bool
    {
        return $this->after->isDefined() || $this->before->isDefined();
    }

    /**
     * The same filters with the words matched another way.
     */
    public function matchedAs(SearchMatching $matching): self
    {
        return clone ($this, ['matching' => $matching]);
    }

    /**
     * The same filters without the period.
     */
    public function withoutDate(): self
    {
        return clone ($this, [
            'after' => new None(),
            'before' => new None(),
        ]);
    }

    /**
     * The words alone, without any filter.
     */
    public function cleared(): self
    {
        return new self($this->words);
    }
}
