<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\TurnDispatchEvent;

/**
 * A turn's dispatch waits, such as while its session's live turn goes on, and is taken again when due.
 *
 * @deprecated
 */
final readonly class TurnDispatchPostponed implements SessionEvent, TurnDispatchEvent
{
    public function __construct(public string $requestId) {}
}
