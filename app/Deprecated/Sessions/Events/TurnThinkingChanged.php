<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A turn's thinking took more text: its new revision and the inbox its answer goes to, never the text itself.
 *
 * @deprecated
 */
final readonly class TurnThinkingChanged implements SessionEvent, SessionFact, SessionTurnEvent
{
    public function __construct(
        public string $turnId,
        public string $sessionId,
        public int $revision,
        public string|null $replyInboxId = null,
    ) {}
}
