<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\AgentSessionEvent;

/**
 * A session's heartbeat was recorded.
 */
final readonly class AgentSessionHeartbeatRecorded implements AgentSessionEvent, SessionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $sessionId,
    ) {}
}
