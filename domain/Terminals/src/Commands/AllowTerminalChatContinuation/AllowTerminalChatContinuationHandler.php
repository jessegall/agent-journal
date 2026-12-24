<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AllowTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Jobs\UndockAllowedTerminal;
use Domain\Terminals\Models\TerminalChat;
use Generator;

/**
 * Allows a terminal to continue its chat and undocks its card.
 */
#[Handles(AllowTerminalChatContinuationCommand::class)]
final readonly class AllowTerminalChatContinuationHandler extends CommandHandler
{
    /**
     * Allows the waiting terminal the owner saw to take up the chat.
     *
     * @param  AllowTerminalChatContinuationCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, UndockAllowedTerminal, mixed, TerminalChat>
     */
    public function handle(AllowTerminalChatContinuationCommand $command, TerminalChat $terminalChat): Generator
    {
        $terminalChat->allowContinuation($command->data);

        yield new UndockAllowedTerminal($command->terminalChatId);

        return $terminalChat;
    }
}
