<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * An agent that works without a terminal was first refused a tool that only works in one.
 */
final readonly class TerminalNeeded implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
