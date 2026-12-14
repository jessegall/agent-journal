<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RenewTerminalChatConnection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(RenewTerminalChatConnectionCommand::class)]
final readonly class RenewTerminalChatConnectionHandler extends CommandHandler
{
    /**
     * Keeps the chat connected a while longer.
     */
    public function handle(TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->renewConnection();

        return $terminalChat;
    }
}
