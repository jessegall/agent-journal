<?php

declare(strict_types=1);

namespace App\Mcp\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * One result the search tool gave: the record it found, its title and address, and the places that hold the words.
 */
final class SearchToolHit extends JournalDto
{
    /**
     * @param  Option<string>  $record  none when the result names no record
     * @param  Option<string>  $title  none when the result has no title
     * @param  Option<string>  $href  none when the result has no address
     * @param  int  $messages  how many messages hold the words; 0 for a record without any, and from an earlier version
     * @param  list<SearchToolMatch>  $matches
     */
    public function __construct(
        public readonly Option $record = new None(),
        public readonly Option $title = new None(),
        public readonly Option $href = new None(),
        public readonly int $messages = 0,
        #[DataCollectionOf(SearchToolMatch::class)]
        public readonly array $matches = [],
    ) {}

    /**
     * The results in the text the tool gave; none for a text that is no list, such as a refusal.
     *
     * @param  string  $output
     * @return Option<list<self>>
     */
    public static function findAllIn(string $output): Option
    {
        $results = json_decode($output, true);

        if (! is_array($results) || ! array_is_list($results)) {
            return new None();
        }

        $hits = array_map(self::from(...), array_filter($results, is_array(...)));

        return new Some(array_values($hits));
    }

    /**
     * The places in messages, each message once.
     *
     * @return list<SearchToolMatch>
     */
    public function messageMatches(): array
    {
        $matches = [];

        foreach ($this->matches as $match) {
            if ($match->isInMessage()) {
                $matches[$match->message->get()] ??= $match;
            }
        }

        return array_values($matches);
    }
}
