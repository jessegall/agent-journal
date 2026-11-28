<?php

declare(strict_types=1);

namespace App\Problems\Values;

/**
 * The occurrence and the version of it the owner saw when they acted.
 */
final readonly class ProblemVersion
{
    public function __construct(
        public string $id,
        public int $version,
    ) {}
}
