<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile's script run stopped at a line to wait for a step.
 */
final readonly class ProfileRunSuspended implements ProfileEvent
{
    public function __construct(
        public string $runId,
        public int $line,
    ) {}
}
