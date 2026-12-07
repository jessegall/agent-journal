<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\ProfileRunEvent;

/**
 * A profile's script run stopped at a line to wait for a step.
 */
final readonly class ProfileRunSuspended implements ProfileEvent, ProfileRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public int $line,
    ) {}
}
