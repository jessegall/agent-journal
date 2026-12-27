<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * The owner allowed a terminal to take up their offline terminal chat.
 */
final readonly class TerminalChatContinuationAllowed implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $projectId,
        public string $inboxId,
    ) {}
}
