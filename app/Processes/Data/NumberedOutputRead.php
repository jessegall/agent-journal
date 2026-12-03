<?php

declare(strict_types=1);

namespace App\Processes\Data;

use Spatie\LaravelData\Data;

/**
 * What a read of a numbered output shows: the run it holds, how each of its parts ended, and the last lines of one
 * stream of the part that started last.
 */
final class NumberedOutputRead extends Data
{
    /**
     * @param  list<string>  $parts
     */
    public function __construct(
        public readonly string $run,
        public readonly array $parts,
        public readonly OutputTail $tail,
    ) {}
}
