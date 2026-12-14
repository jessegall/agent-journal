<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A chat no longer belongs to a terminal: its agent runs in the journal's containers from then on.
 */
final readonly class TerminalChatDeleted implements TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
