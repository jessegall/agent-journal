<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use Domain\Core\Agents\Events\AgentEvent;

/**
 * A user let the agent of a terminal chat work without its terminal, or have its work wait.
 */
final readonly class TerminalWorkWithoutSwitched implements TerminalWaitEvent, AgentEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
        public string $actorId,
        public string $agentId,
        public int $number,
    ) {}
}
