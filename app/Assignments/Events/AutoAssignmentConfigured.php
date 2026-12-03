<?php

declare(strict_types=1);

namespace App\Assignments\Events;

/**
 * A record's automatic assignment was switched on or off, with its candidates and size.
 */
final readonly class AutoAssignmentConfigured implements AssignmentEvent
{
    public function __construct(
        public string $autoAssignmentId,
        public bool $isEnabled,
        public int $size,
    ) {}
}
