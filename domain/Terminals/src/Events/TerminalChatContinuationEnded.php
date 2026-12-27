<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A terminal no longer waits to take up an offline terminal chat: the owner refused it, its user left, or it waited too
 * long.
 */
final readonly class TerminalChatContinuationEnded implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $projectId,
        public string $inboxId,
    ) {}
}
