<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\AgentSessionEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A session's heartbeat was recorded.
 *
 * @deprecated
 */
final readonly class AgentSessionHeartbeatRecorded implements AgentSessionEvent, SessionEvent
{
    public function __construct(
        public string $sessionId,
    ) {}
}
