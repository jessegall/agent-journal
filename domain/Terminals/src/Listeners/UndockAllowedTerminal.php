<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Terminals\Events\TerminalChatContinuationAllowed;
use Domain\Terminals\Models\TerminalChat;

/**
 * Closes the card of a terminal once its owner allowed it.
 */
final readonly class UndockAllowedTerminal
{
    public function __construct(private ChatApi $chat) {}

    /**
     * Closes the card in every chat.
     */
    public function handle(TerminalChatContinuationAllowed $allowed): void
    {
        $this->chat->undock(RecordReference::to(TerminalChat::class, $allowed->terminalChatId));
    }
}
