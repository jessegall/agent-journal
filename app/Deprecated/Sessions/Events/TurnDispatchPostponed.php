<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\TurnDispatchEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A turn's dispatch waits, such as while its session's live turn goes on, and is taken again when due.
 *
 * @deprecated
 */
final readonly class TurnDispatchPostponed implements SessionEvent, TurnDispatchEvent
{
    public function __construct(public string $requestId) {}
}
