<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\AgentSessionEvent;

/**
 * A session ended.
 *
 * @deprecated
 */
final readonly class AgentSessionEnded implements AgentSessionEvent, SessionEvent
{
    public function __construct(
        public string $sessionId,
    ) {}
}
