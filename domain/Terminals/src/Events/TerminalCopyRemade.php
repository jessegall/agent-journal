<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * The machine of a chat made its copy of the project anew.
 */
final readonly class TerminalCopyRemade implements TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
