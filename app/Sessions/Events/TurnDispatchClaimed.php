<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\TurnDispatchEvent;

/**
 * The dispatcher took a turn's dispatch under a new claim, to start the turn.
 */
final readonly class TurnDispatchClaimed implements SessionEvent, TurnDispatchEvent
{
    use DefersUntilCommit;

    public function __construct(public string $requestId) {}
}
