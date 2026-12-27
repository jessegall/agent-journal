<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AllowTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

/**
 * Allows a terminal to continue its chat.
 */
#[Handles(AllowTerminalChatContinuationCommand::class)]
final readonly class AllowTerminalChatContinuationHandler extends CommandHandler
{
    /**
     * Allows the waiting terminal the owner saw to take up the chat.
     */
    public function handle(AllowTerminalChatContinuationCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->allowContinuation($command->data);

        return $terminalChat;
    }
}
