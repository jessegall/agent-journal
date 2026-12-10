<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Processes\Grammar\Unparsed\UnparsedList;

/**
 * A list part-way through: its reading, and whether a ; may follow the item read last.
 *
 * @deprecated
 */
final readonly class ListItemReading
{
    public function __construct(public UnparsedList $toParse, public bool $canTakeSemicolon) {}
}
