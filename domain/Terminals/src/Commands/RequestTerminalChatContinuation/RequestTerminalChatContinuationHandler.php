<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RequestTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Jobs\DockWaitingTerminal;
use Domain\Terminals\Models\TerminalChat;
use Generator;

/**
 * Records a continuation request and docks the waiting terminal.
 */
#[Handles(RequestTerminalChatContinuationCommand::class)]
final readonly class RequestTerminalChatContinuationHandler extends CommandHandler
{
    /**
     * Lets the chat wait for its owner to allow the terminal that requested it.
     *
     * @param  RequestTerminalChatContinuationCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, DockWaitingTerminal, mixed, TerminalChat>
     */
    public function handle(RequestTerminalChatContinuationCommand $command, TerminalChat $terminalChat): Generator
    {
        $terminalChat->requestToContinue($command->data);

        yield new DockWaitingTerminal($command->terminalChatId);

        return $terminalChat;
    }
}
