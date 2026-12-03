<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A user's presence was confirmed at a moment.
 */
final readonly class UserPresenceConfirmed implements SessionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $presenceId,
    ) {}
}
