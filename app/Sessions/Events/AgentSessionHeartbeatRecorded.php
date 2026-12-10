<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\AgentSessionEvent;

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
