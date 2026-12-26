<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\LetAgentsReadOutside;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatSettings;

/**
 * Saves the setting of the chat.
 */
#[Handles(LetAgentsReadOutsideCommand::class)]
final readonly class LetAgentsReadOutsideHandler extends CommandHandler
{
    /**
     * Changes the setting for every child agent of the chat, also those at work.
     */
    public function handle(LetAgentsReadOutsideCommand $command): void
    {
        ChatSettings::ofChat($command->chatId)->letChildrenReadOutside($command->isAllowed);
    }
}
