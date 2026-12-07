<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\AgentSessionEvent;

/**
 * A session recorded the work container its turns run in, under a new generation.
 */
final readonly class SessionWorkContainerRecorded implements AgentSessionEvent, SessionEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId, public string $containerId) {}
}
