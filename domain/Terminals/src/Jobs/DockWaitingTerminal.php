<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Terminals\Models\TerminalChat;

/**
 * Shows a terminal that waits to go on with a chat in that chat, where its owner allows it.
 */
final readonly class DockWaitingTerminal implements Job
{
    public function __construct(public string $terminalChatId) {}

    /**
     * Docks the terminal's card, or shows the one of an earlier request again.
     */
    public function handle(ChatApi $chats): void
    {
        $record = RecordReference::to(TerminalChat::class, $this->terminalChatId);

        foreach (TerminalChat::findById($this->terminalChatId) as $chat) {
            $chats->dockAgain($chat->inbox_id, $record);
        }
    }
}
