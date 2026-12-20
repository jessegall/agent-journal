<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A terminal chat's driver gave a sign, so the chat stays connected a while longer.
 */
final readonly class TerminalChatConnectionRenewed implements TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
    ) {}
}
