<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use RuntimeException;

/**
 * A query gave back more records at once than the journal allows while it is developed.
 */
final class TooManyRecords extends RuntimeException
{
    /**
     * @param  string  $message
     * @param  string  $place  the file and line that asked for the records
     */
    private function __construct(string $message, public readonly string $place)
    {
        parent::__construct($message);
    }

    /**
     * Names how many records came back, the code that asked for them and the query.
     *
     * @param  int  $count
     * @param  string  $query
     * @param  Option<string>  $place  none when a library asked by itself
     * @return self
     */
    public static function from(int $count, string $query, Option $place = new None()): self
    {
        $most = QueryLimit::MOST_RECORDS;
        $asker = $place->getOrElse('vendor');

        return new self("{$asker} read {$count} records with one query, where {$most} is the most: {$query}", $asker);
    }
}
