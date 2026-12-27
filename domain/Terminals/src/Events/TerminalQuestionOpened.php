<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * The driver of a terminal chat asks its user something in the terminal, and waits for the answer.
 */
final readonly class TerminalQuestionOpened implements TerminalWaitEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $projectId,
        public string $inboxId,
    ) {}
}
