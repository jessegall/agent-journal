<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\TurnDispatchEvent;

/**
 * A turn's dispatch is done: its turn started, or will never start.
 *
 * @deprecated
 */
final readonly class TurnDispatchFinished implements SessionEvent, TurnDispatchEvent
{
    public function __construct(public string $requestId) {}
}
