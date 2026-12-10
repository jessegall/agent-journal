<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change to a stop attempt: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface StopVerificationEvent extends Event
{
    public string $attemptId { get; }
}
