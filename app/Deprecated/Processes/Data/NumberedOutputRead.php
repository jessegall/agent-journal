<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Data;
use App\Deprecated\Processes\Data\OutputTail;

/**
 * What a read of a numbered output shows: the run it holds, how each of its segments ended, and the last lines of one
 * stream of the segment that started last.
 *
 * @deprecated
 */
final class NumberedOutputRead extends Data
{
    /**
     * @param  list<string>  $segments
     */
    public function __construct(
        public readonly string $run,
        public readonly array $segments,
        public readonly OutputTail $tail,
    ) {}
}
