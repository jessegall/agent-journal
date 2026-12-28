<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A run on a connected machine has changed its project copy or working state.
 */
final readonly class MachineRunChanged implements MachineRunEvent, TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
