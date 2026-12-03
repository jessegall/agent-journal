<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Sessions\Contracts\SessionTurnEvent;
use App\Sessions\Enums\TurnStatus;

/**
 * A session's turn started, its agent began to work, or the turn ended.
 */
final readonly class SessionTurnChanged implements AgentActivityUpdate, SessionEvent, SessionTurnEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId, public TurnStatus $status) {}
}
