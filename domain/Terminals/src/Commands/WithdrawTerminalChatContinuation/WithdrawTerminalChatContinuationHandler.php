<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\WithdrawTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

/**
 * Ends the wait of a terminal that no longer waits to continue a chat.
 */
#[Handles(WithdrawTerminalChatContinuationCommand::class)]
final readonly class WithdrawTerminalChatContinuationHandler extends CommandHandler
{
    /**
     * Ends the wait of the terminal with the secret, and leaves that of a later one alone.
     */
    public function handle(WithdrawTerminalChatContinuationCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->withdrawContinuation($command->secretDigest);

        return $terminalChat;
    }
}
