<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchPart;

/**
 * A record that holds the words searched for: the record, its title, a line about it when it has one and the address
 * of its page, with the places in it that hold them.
 */
final readonly class SearchHit
{
    /**
     * @param  RecordReference  $record
     * @param  string  $title
     * @param  string  $address
     * @param  list<SearchMatch>  $matches  the places that hold the words
     * @param  bool  $isNamed  whether the words stand in the name of the record
     * @param  Option<string>  $line
     * @param  int  $partCount  how many parts hold the words, such as messages, also those without a place here
     * @param  Option<FoundAs>  $foundAs  what the search shows the record as
     * @param  bool  $isNaming  whether another title is being made for the record
     * @param  int  $score  how many of the words the text of it that holds most holds
     */
    public function __construct(
        public RecordReference $record,
        public string $title,
        public string $address,
        public array $matches = [],
        public bool $isNamed = false,
        public Option $line = new None(),
        public int $partCount = 0,
        public Option $foundAs = new None(),
        public bool $isNaming = false,
        public int $score = 0,
    ) {}

    /**
     * The hit for a record, at its page's route, with no line under its title.
     */
    public static function of(RootModel $record, string $route, string $title): self
    {
        $reference = RecordReference::of($record);
        $address = route($route, $record->getKey());

        return new self($reference, $title, $address);
    }

    /**
     * The first of its places, one for each part that holds the words, at most as many as shown.
     *
     * @param  int  $shown
     * @return list<SearchMatch>
     */
    public function shownMatches(int $shown): array
    {
        if ($shown >= count($this->matches)) {
            return $this->matches;
        }

        $places = [];

        foreach ($this->matches as $index => $match) {
            $key = $match->part->map(static fn (SearchPart $part): string => $part->id)->getOrElse((string) $index);

            $places[$key] ??= $match;
        }

        return array_slice(array_values($places), 0, $shown);
    }

    /**
     * The same hit with the places that hold the words; a place in the attribute that names the record makes it a named
     * one.
     *
     * @param  list<SearchMatch>  $matches
     * @param  string  $nameAttribute
     * @return self
     */
    public function withMatches(array $matches, string $nameAttribute): self
    {
        $isNamed = array_any($matches, static fn (SearchMatch $match): bool => $match->attribute === $nameAttribute);

        return clone ($this, [
            'matches' => $matches,
            'isNamed' => $isNamed,
        ]);
    }

    /**
     * The same hit with how many of the words its best text holds.
     */
    public function withScore(int $score): self
    {
        return clone ($this, ['score' => $score]);
    }

    /**
     * The same hit with how many of its parts hold the words.
     */
    public function withPartCount(int $count): self
    {
        return clone ($this, ['partCount' => $count]);
    }

    /**
     * The same hit with what the search shows its record as.
     *
     * @param  Option<FoundAs>  $foundAs
     * @return self
     */
    public function withFoundAs(Option $foundAs = new None()): self
    {
        return clone ($this, ['foundAs' => $foundAs]);
    }

    /**
     * The same hit with whether another title is being made for its record.
     */
    public function naming(bool $isNaming): self
    {
        return clone ($this, ['isNaming' => $isNaming]);
    }

    /**
     * The same hit with a line under its title.
     */
    public function withLine(string $line): self
    {
        return clone ($this, ['line' => new Some($line)]);
    }

    /**
     * The hit opening another address than its record's plain one, such as with a filter beside it.
     */
    public function withAddress(string $address): self
    {
        return clone ($this, ['address' => $address]);
    }
}
