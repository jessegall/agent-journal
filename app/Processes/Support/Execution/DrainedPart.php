<?php

declare(strict_types=1);

namespace App\Processes\Support\Execution;

use App\Processes\Execution\SpawnedPart;

/**
 * A started part whose output was read while it ran: the standard output kept for a substitution, and whether the
 * output was read to its end before the drain stopped.
 */
final readonly class DrainedPart
{
    public function __construct(
        public SpawnedPart $spawned,
        public string $stdout,
        public string $printed,
        public bool $isDrained,
    ) {}
}
