<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What to look for, and where: everywhere, in one type of record, in one attribute of it or inside one record.
 */
final class SearchQuery extends JournalDto
{
    /**
     * @param  string  $words
     * @param  int  $limit  the most hits to give
     * @param  Option<string>  $type  the type of record to look in, such as task
     * @param  Option<string>  $attribute  the attribute to look in, such as title or messages.body
     * @param  Option<string>  $recordId  the one record of the type to look inside
     */
    public function __construct(
        public readonly string $words,
        public readonly int $limit,
        public readonly Option $type = new None(),
        public readonly Option $attribute = new None(),
        public readonly Option $recordId = new None(),
    ) {}
}
