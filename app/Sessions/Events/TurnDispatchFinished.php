<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\TurnDispatchEvent;

/**
 * A turn's dispatch is done: its turn started, or will never start.
 */
final readonly class TurnDispatchFinished implements SessionEvent, TurnDispatchEvent
{
    use DefersUntilCommit;

    public function __construct(public string $requestId) {}
}
