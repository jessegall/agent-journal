<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\SessionEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about the dispatch of one turn request: every event of that subject implements it, so a listener typed on it
 * receives them all.
 */
interface TurnDispatchEvent extends Event, SessionEntity
{
    public string $requestId { get; }
}
