<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\AgentSessionEvent;

/**
 * A session's model or effort changed; its next runs use the new one.
 */
final readonly class SessionSettingsChanged implements AgentSessionEvent, SessionEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId) {}
}
