<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTypedSettings;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(RecordTypedSettingsCommand::class)]
final readonly class RecordTypedSettingsHandler extends CommandHandler
{
    /**
     * Has the chat keep what was typed.
     */
    public function handle(RecordTypedSettingsCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->recordTypedSettings($command->model, $command->effort, $command->compactWindow);

        return $terminalChat;
    }
}
