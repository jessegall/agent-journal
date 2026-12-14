<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AllowTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(AllowTerminalChatContinuationCommand::class)]
final readonly class AllowTerminalChatContinuationHandler extends CommandHandler
{
    /**
     * Allows the waiting terminal to take up the chat.
     */
    public function handle(TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->allowContinuation();

        return $terminalChat;
    }
}
