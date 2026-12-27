<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * The journal typed a model, an effort or a window in the driver of a terminal chat, or the driver reported what was
 * typed.
 */
final readonly class TerminalSettingsTyped implements TerminalSettingsEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}
