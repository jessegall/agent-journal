<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\AgentSessionEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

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
