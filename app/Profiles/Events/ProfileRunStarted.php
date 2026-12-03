<?php

declare(strict_types=1);

namespace App\Profiles\Events;

use App\Accounts\Events\AccountEvent;
use App\Sessions\Contracts\ProfileRunEvent;

/**
 * A profile's script run started on the process generation given.
 */
final readonly class ProfileRunStarted implements AccountEvent, ProfileRunEvent
{
    public function __construct(
        public string $runId,
        public int $generation,
    ) {}
}
