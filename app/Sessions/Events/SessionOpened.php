<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\States\Data\StackTarget;

/**
 * A start began a journal session for an agent, raised inside the start transaction.
 */
final readonly class SessionOpened implements AgentActivityUpdate, SessionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $agentId,
        public string $sessionId,
    ) {}

    public function stackTarget(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }
}
