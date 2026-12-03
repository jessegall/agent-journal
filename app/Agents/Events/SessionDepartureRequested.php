<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A session was asked to leave: it takes no new turn and ends once its last attempt is confirmed gone.
 */
final readonly class SessionDepartureRequested implements AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId) {}
}
