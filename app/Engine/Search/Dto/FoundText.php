<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Search\SearchHit;

/**
 * A text inside a record that holds the words, and the record it stands in.
 */
final class FoundText extends JournalDto
{
    /**
     * @param  SearchHit  $record
     * @param  SearchMatch  $match
     * @param  int  $score  how many of the words the text holds
     */
    public function __construct(
        public readonly SearchHit $record,
        public readonly SearchMatch $match,
        public readonly int $score,
    ) {}
}
