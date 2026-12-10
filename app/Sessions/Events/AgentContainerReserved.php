<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\SessionTurnEvent;

/**
 * A turn reserved the start of its container under the digest of what it starts.
 *
 * @deprecated
 */
final readonly class AgentContainerReserved implements SessionEvent, SessionTurnEvent
{
    public function __construct(public string $turnId, public string $sessionId) {}
}
