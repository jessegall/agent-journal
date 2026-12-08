<?php

declare(strict_types=1);

namespace App\Sessions\Events;

/**
 * A user's presence was confirmed at a moment.
 */
final readonly class UserPresenceConfirmed implements SessionEvent
{
    public function __construct(
        public string $presenceId,
    ) {}
}
