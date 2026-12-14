<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * A comparison with null or undefined in a condition of a template.
 */
final readonly class NullComparison
{
    /**
     * @param  int  $start  where the comparison starts in the file
     * @param  int  $line
     * @param  string  $written  the comparison
     * @param  string|null  $short  the value itself, or its denial; none when the type of the value is not known
     */
    public function __construct(
        public int $start,
        public int $line,
        public string $written,
        public string|null $short = null,
    ) {}
}
