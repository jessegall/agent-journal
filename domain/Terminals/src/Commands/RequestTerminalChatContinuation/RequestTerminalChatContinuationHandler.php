<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RequestTerminalChatContinuation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Models\TerminalChat;

#[Handles(RequestTerminalChatContinuationCommand::class)]
final readonly class RequestTerminalChatContinuationHandler extends CommandHandler
{
    /**
     * Lets the chat wait for its owner to allow the terminal that requested it.
     */
    public function handle(TerminalChat $terminalChat, RequestTerminalChatContinuationData $data): TerminalChat
    {
        $terminalChat->requestToContinue($data);

        return $terminalChat;
    }
}
