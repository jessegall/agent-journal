<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * The start of an agent waits, as the Journal CLI on its machine is too old for it.
 */
final readonly class TerminalStartHeldBack implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
