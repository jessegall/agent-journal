<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\AgentSessionEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A session's model or effort changed; its next runs use the new one.
 *
 * @deprecated
 */
final readonly class SessionSettingsChanged implements AgentSessionEvent, SessionEvent
{
    public function __construct(public string $sessionId) {}
}
