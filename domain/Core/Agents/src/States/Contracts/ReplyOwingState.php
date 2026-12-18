<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Contracts;

/**
 * A state of an agent that owes a reply to a message of an inbox.
 */
interface ReplyOwingState
{
    /**
     * Whether the agent still has to take the message, in that inbox.
     */
    public function awaitsTurnIn(string $inboxId): bool;
}
