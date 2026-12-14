<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A terminal chat went offline: its program closed or gave no sign for a while.
 */
final readonly class TerminalChatDisconnected implements TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
