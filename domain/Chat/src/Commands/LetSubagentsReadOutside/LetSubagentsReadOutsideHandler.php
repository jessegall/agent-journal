<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\LetSubagentsReadOutside;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatSettings;

/**
 * Saves the setting of the chat.
 */
#[Handles(LetSubagentsReadOutsideCommand::class)]
final readonly class LetSubagentsReadOutsideHandler extends CommandHandler
{
    /**
     * Changes the setting for every subagent of the chat, also those at work.
     */
    public function handle(LetSubagentsReadOutsideCommand $command): void
    {
        ChatSettings::ofChat($command->chatId)->letSubagentsReadOutside($command->isAllowed);
    }
}
