<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RequestTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Jobs\EndLongWait;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\RestartCodeStore;
use Generator;

/**
 * Records a continuation request, and ends the wait for its owner after a while.
 */
#[Handles(RequestTerminalChatContinuationCommand::class)]
final readonly class RequestTerminalChatContinuationHandler extends CommandHandler
{
    public function __construct(private RestartCodeStore $restartCodes) {}

    /**
     * Lets the chat wait for its owner to allow the terminal that requested it.
     *
     * @param  RequestTerminalChatContinuationCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, EndLongWait, mixed, TerminalChat>
     */
    public function handle(RequestTerminalChatContinuationCommand $command, TerminalChat $terminalChat): Generator
    {
        $terminalChat->requestToContinue($command->data, $this->restartCodes, $command->restartDigest);

        if ($terminalChat->isWaitingForOwner()) {
            yield new EndLongWait($command->terminalChatId, $command->data->continueSecretDigest);
        }

        return $terminalChat;
    }
}
