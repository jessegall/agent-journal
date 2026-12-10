<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Events\SessionEvent;
/**
 * A user's presence was confirmed at a moment.
 *
 * @deprecated
 */
final readonly class UserPresenceConfirmed implements SessionEvent
{
    public function __construct(
        public string $presenceId,
    ) {}
}
