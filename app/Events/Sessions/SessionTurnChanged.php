<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Navigation\Contracts\AgentActivityUpdate;
use App\Sessions\Contracts\SessionTurnEvent;
use App\Sessions\Enums\TurnStatus;

/**
 * A session's turn started, its agent began to work, or the turn ended.
 */
final readonly class SessionTurnChanged implements AgentActivityUpdate, SessionEvent, SessionTurnEvent
{
    public function __construct(public string $sessionId, public TurnStatus $status) {}
}
