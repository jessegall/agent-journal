<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Records\RecordReference;

/**
 * A record that holds the words searched for: the record, its title and a line about it.
 */
final readonly class SearchHit
{
    public function __construct(public RecordReference $record, public string $title, public string $line) {}
}
