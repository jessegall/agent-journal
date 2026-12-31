<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * The agent of a closed terminal could not go on without it, and is not tried again until something changes.
 */
final readonly class TerminalStartFailed implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
