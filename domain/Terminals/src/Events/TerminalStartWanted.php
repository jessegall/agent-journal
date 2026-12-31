<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * Work waits for the agent of a closed terminal, which may start without one.
 */
final readonly class TerminalStartWanted implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
