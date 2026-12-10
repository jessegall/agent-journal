<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Deprecated\Sessions\Contracts\SessionTurnEvent;
use App\Deprecated\Sessions\Enums\TurnStatus;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A session's turn started, its agent began to work, or the turn ended.
 *
 * @deprecated
 */
final readonly class SessionTurnChanged implements AgentActivityUpdate, SessionEvent, SessionTurnEvent
{
    public function __construct(public string $sessionId, public TurnStatus $status) {}
}
