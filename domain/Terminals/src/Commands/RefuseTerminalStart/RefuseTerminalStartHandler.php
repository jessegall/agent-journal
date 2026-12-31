<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RefuseTerminalStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Data\TerminalStartFailureData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(RefuseTerminalStartCommand::class)]
final readonly class RefuseTerminalStartHandler extends CommandHandler
{
    /**
     * Keeps the reason with the chat.
     *
     * @param  RefuseTerminalStartCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(RefuseTerminalStartCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $failure = TerminalStartFailureData::from(['reason' => $command->reason]);

        $terminalChat->refuseStart($failure);

        return $terminalChat->asResource();
    }
}
