<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\ProfileRunEvent;
use Domain\Profiles\Enums\ProfileRunStatus;

/**
 * A profile's script run finished in the state given.
 */
final readonly class ProfileRunFinished implements ProfileEvent, ProfileRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public ProfileRunStatus $status,
    ) {}
}
