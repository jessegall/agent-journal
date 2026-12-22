<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Terminals\Events\TerminalChatContinuationRequested;
use Domain\Terminals\Models\TerminalChat;

/**
 * Shows a terminal that waits to go on with a chat in that chat, where its owner allows it.
 */
final readonly class DockWaitingTerminal
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Docks the terminal's card, or shows the one of an earlier request again.
     */
    public function handle(TerminalChatContinuationRequested $requested): void
    {
        $record = RecordReference::to(TerminalChat::class, $requested->terminalChatId);
        $data = CreateDockItemData::new($record->toText());

        foreach (TerminalChat::query()->whereKey($requested->terminalChatId)->option() as $chat) {
            $this->commands->dispatch(new CreateDockItemCommand($chat->inbox_id, $data));
        }
    }
}
