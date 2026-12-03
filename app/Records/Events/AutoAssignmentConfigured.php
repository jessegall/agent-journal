<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A record's automatic assignment was switched on or off, with its candidates and size.
 */
final readonly class AutoAssignmentConfigured implements RecordEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $autoAssignmentId,
        public bool $isEnabled,
        public int $size,
    ) {}
}
