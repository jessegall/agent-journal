<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StopTerminalStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(StopTerminalStartCommand::class)]
final readonly class StopTerminalStartHandler extends CommandHandler
{
    /**
     * Ends the start that waits for the chat, until a user writes in it again.
     *
     * @param  StopTerminalStartCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(StopTerminalStartCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $terminalChat->stopWantedStart();

        return $terminalChat->asResource();
    }
}
