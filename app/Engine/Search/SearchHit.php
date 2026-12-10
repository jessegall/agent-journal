<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Records\RecordReference;
use PhpOption\Option;

/**
 * A record that holds the words searched for: the record, its title and a line about it when it has one.
 */
final readonly class SearchHit
{
    /**
     * @param  Option<string>  $line
     */
    public function __construct(public RecordReference $record, public string $title, public Option $line) {}
}
