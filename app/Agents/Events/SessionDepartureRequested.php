<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * A session was asked to leave: it takes no new turn and ends once its last attempt is confirmed gone.
 *
 * @deprecated
 */
final readonly class SessionDepartureRequested implements AgentActivityUpdate, AgentEvent
{
    public function __construct(public string $sessionId) {}
}
