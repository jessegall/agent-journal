<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A terminal took up an offline terminal chat with a new run of the same agent.
 */
final readonly class TerminalChatReconnected implements TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $driverRunId,
    ) {}
}
