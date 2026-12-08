<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A profile's script run started on the process generation given.
 */
final readonly class ProfileRunStarted implements ProfileEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public int $generation,
    ) {}
}
