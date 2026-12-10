<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A start began a journal session for an agent, raised inside the start transaction.
 *
 * @deprecated
 */
final readonly class SessionOpened implements AgentActivityUpdate, SessionEvent
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
    ) {}

    public function stackTarget(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }
}
