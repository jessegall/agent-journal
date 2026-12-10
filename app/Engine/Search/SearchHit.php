<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Records\RecordReference;
use PhpOption\Option;

/**
 * A record that holds the words searched for: the record, its title, a line about it when it has one and the address
 * of its page.
 */
final readonly class SearchHit
{
    /**
     * @param  Option<string>  $line
     */
    public function __construct(
        public RecordReference $record,
        public string $title,
        public Option $line,
        public string $address,
    ) {}
}
