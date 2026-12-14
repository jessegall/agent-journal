<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DisconnectTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(DisconnectTerminalChatCommand::class)]
final readonly class DisconnectTerminalChatHandler extends CommandHandler
{
    /**
     * Marks the chat offline.
     */
    public function handle(TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->disconnect();

        return $terminalChat;
    }
}
