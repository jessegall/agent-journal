<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile's script run started on the process generation given.
 */
final readonly class ProfileRunStarted implements ProfileEvent
{
    public function __construct(
        public string $runId,
        public int $generation,
    ) {}
}
