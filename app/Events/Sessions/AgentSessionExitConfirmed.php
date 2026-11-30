<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Sessions\Contracts\AgentSessionEvent;

/**
 * The host proved that nothing of a session runs any more: its driver, tools and runs ended or never ran, so the
 * access it ran with is gone.
 */
final readonly class AgentSessionExitConfirmed implements AgentSessionEvent, SessionEvent
{
    public function __construct(
        public string $sessionId,
    ) {}
}
