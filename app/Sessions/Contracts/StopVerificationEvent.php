<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\SessionEntity;
use App\States\Contracts\Events\Event;

/**
 * A change to a stop attempt: every event of it implements this, so a listener typed on it receives them all.
 */
interface StopVerificationEvent extends Event, SessionEntity
{
    public string $attemptId { get; }
}
