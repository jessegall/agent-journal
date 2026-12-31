<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordAccountChangeWait;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(RecordAccountChangeWaitCommand::class)]
final readonly class RecordAccountChangeWaitHandler extends CommandHandler
{
    /**
     * Keeps it with the chat, which the menu of the agent shows.
     */
    public function handle(RecordAccountChangeWaitCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->waitToChangeAccount($command->wait);

        return $terminalChat;
    }
}
