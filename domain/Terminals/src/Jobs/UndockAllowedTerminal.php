<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Terminals\Models\TerminalChat;

/**
 * Closes the card of a terminal once its owner allowed it.
 */
final readonly class UndockAllowedTerminal implements Job
{
    public function __construct(public string $terminalChatId) {}

    /**
     * Closes the card in every chat.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undock(RecordReference::to(TerminalChat::class, $this->terminalChatId));
    }
}
