<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Models\TerminalChat;

/**
 * Has a terminal on a laptop wait to go on with a closed chat.
 */
trait WaitsForOwner
{
    use StartsTerminalChats;

    /**
     * The chat of a new terminal, closed, with a terminal that waits to go on with it under the code.
     */
    private function waitingChat(string $code = 'ABC123'): TerminalChat
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new EndDriverRunCommand($run->id));
        $this->requestWith($chat, $code);

        return $chat->fresh();
    }

    /**
     * Requests to go on with the chat from a terminal that shows the code, whose secret is that code.
     */
    private function requestWith(TerminalChat $chat, string $code): void
    {
        $data = RequestTerminalChatContinuationData::new($code, self::digestOf($code), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));
    }

    /**
     * The digest of the secret of the terminal that shows the code.
     */
    private static function digestOf(string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * What the terminal that shows the code sends to take up the chat.
     */
    private static function proofOf(string $code): ContinuationProofData
    {
        return ContinuationProofData::new(self::digestOf($code), 1);
    }
}
