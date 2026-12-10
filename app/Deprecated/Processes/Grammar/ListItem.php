<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Processes\Grammar\Unparsed\UnparsedList;

/**
 * One and-or chain read for a list, not yet placed in it.
 *
 * @deprecated
 */
final readonly class ListItem
{
    public function __construct(public UnparsedList $toParse, public int $node) {}
}
