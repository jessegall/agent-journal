<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\SessionFact;
use App\Sessions\Contracts\SessionTurnEvent;
use App\Sessions\Enums\SessionTurnStatus;

/**
 * A turn of a session was reserved, started running, exited or failed.
 *
 * @deprecated
 */
final readonly class SessionTurnRecorded implements SessionEvent, SessionFact, SessionTurnEvent
{
    public function __construct(
        public string $turnId,
        public string $sessionId,
        public SessionTurnStatus $status,
    ) {}
}
