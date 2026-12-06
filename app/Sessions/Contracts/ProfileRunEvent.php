<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\SessionEntity;
use App\States\Contracts\Events\Event;

/**
 * A change to a profile run: every event of it implements this, so a listener typed on it receives them all.
 */
interface ProfileRunEvent extends Event, SessionEntity
{
    public string $runId { get; }
}
