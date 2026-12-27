<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A terminal requested to take up an offline terminal chat, and waits for its owner to allow it.
 */
final readonly class TerminalChatContinuationRequested implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $projectId,
        public string $inboxId,
    ) {}
}
