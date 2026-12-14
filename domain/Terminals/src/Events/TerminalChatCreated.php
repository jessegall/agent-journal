<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A chat was started in a linked folder, with its agent in the project.
 */
final readonly class TerminalChatCreated implements TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
        public string $projectId,
    ) {}
}
