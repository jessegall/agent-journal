<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about the dispatch of one turn request: every event of that subject implements it, so a listener typed on it
 * receives them all.
 *
 * @deprecated
 */
interface TurnDispatchEvent extends Event
{
    public string $requestId { get; }
}
