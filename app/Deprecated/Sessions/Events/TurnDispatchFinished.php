<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\TurnDispatchEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A turn's dispatch is done: its turn started, or will never start.
 *
 * @deprecated
 */
final readonly class TurnDispatchFinished implements SessionEvent, TurnDispatchEvent
{
    public function __construct(public string $requestId) {}
}
