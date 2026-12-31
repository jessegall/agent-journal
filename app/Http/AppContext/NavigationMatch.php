<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalDto;

/**
 * The entry that fits a path best: how long its address is, and its keys with those of its parents.
 */
final class NavigationMatch extends JournalDto
{
    /**
     * @param  int  $length
     * @param  list<string>  $keys
     */
    public function __construct(
        public readonly int $length = -1,
        public readonly array $keys = [],
    ) {}
}
