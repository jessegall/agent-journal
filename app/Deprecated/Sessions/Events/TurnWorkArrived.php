<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * Something new waits for an agent's running session, under a key that names where it came from: the session's turn
 * state keeps it until a turn has answered it.
 *
 * @deprecated
 */
final readonly class TurnWorkArrived implements SessionEvent, SessionFact
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $originKey,
        public string $prompt,
        public string|null $replyInboxId = null,
    ) {}
}
