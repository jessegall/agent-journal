<?php

declare(strict_types=1);

namespace App\Mcp\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One result the search tool gave: the record it found and its title.
 */
final class SearchToolHit extends JournalDto
{
    /**
     * @param  Option<string>  $record  none when the result names no record
     * @param  Option<string>  $title  none when the result has no title
     */
    public function __construct(
        public readonly Option $record = new None(),
        public readonly Option $title = new None(),
    ) {}
}
