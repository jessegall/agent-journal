<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Values\StackTarget;

/**
 * A start began a journal session for an agent, raised inside the start transaction.
 */
final readonly class SessionOpened implements SessionEvent
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string|null $conversationId = null,
    ) {}

    public function stackTarget(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }
}
