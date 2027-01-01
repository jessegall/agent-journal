<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One place in a record that holds the words: the attribute, the line and, for a part of the record such as a chapter of
 * a document, the number of that part.
 */
final class SearchMatch extends JournalDto
{
    /**
     * @param  string  $attribute
     * @param  int  $lineNumber
     * @param  string  $line
     * @param  Option<int>  $section
     * @param  Option<SearchPart>  $part  none for a part a search does not show by itself
     * @param  Option<SearchWriting>  $writing  none for a text of a record that says no time
     */
    public function __construct(
        public readonly string $attribute,
        public readonly int $lineNumber,
        public readonly string $line,
        public readonly Option $section,
        public readonly Option $part = new None(),
        public readonly Option $writing = new None(),
    ) {}
}
