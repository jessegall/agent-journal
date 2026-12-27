<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * The driver of a terminal chat no longer waits for an answer in the terminal.
 */
final readonly class TerminalQuestionEnded implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $projectId,
        public string $inboxId,
    ) {}
}
