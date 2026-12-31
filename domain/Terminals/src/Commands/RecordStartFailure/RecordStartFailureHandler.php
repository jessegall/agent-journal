<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordStartFailure;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Data\TerminalStartFailureData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(RecordStartFailureCommand::class)]
final readonly class RecordStartFailureHandler extends CommandHandler
{
    /**
     * Keeps the reason with the chat.
     *
     * @param  RecordStartFailureCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(RecordStartFailureCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $failure = TerminalStartFailureData::from(['reason' => $command->reason]);

        $terminalChat->recordStartFailure($failure);

        return $terminalChat->asResource();
    }
}
