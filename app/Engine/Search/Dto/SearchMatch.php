<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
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
     */
    public function __construct(
        public readonly string $attribute,
        public readonly int $lineNumber,
        public readonly string $line,
        public readonly Option $section,
    ) {}
}
