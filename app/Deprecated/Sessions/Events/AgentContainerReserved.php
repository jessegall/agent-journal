<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A turn reserved the start of its container under the digest of what it starts.
 *
 * @deprecated
 */
final readonly class AgentContainerReserved implements SessionEvent, SessionTurnEvent
{
    public function __construct(public string $turnId, public string $sessionId) {}
}
