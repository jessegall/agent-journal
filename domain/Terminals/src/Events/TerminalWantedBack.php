<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A terminal asked for a chat whose agent runs without one.
 */
final readonly class TerminalWantedBack implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
