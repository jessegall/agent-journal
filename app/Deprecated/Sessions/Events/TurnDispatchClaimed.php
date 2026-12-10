<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\TurnDispatchEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * The dispatcher took a turn's dispatch under a new claim, to start the turn.
 *
 * @deprecated
 */
final readonly class TurnDispatchClaimed implements SessionEvent, TurnDispatchEvent
{
    public function __construct(public string $requestId) {}
}
