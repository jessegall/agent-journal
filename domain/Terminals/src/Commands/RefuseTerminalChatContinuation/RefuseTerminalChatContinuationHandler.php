<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RefuseTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

/**
 * Refuses a terminal that waits to continue a chat.
 */
#[Handles(RefuseTerminalChatContinuationCommand::class)]
final readonly class RefuseTerminalChatContinuationHandler extends CommandHandler
{
    /**
     * Refuses the waiting terminal the owner saw.
     */
    public function handle(RefuseTerminalChatContinuationCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->refuseContinuation($command->data);

        return $terminalChat;
    }
}
