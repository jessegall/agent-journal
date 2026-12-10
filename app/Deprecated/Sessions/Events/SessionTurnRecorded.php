<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Events\SessionEvent;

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
