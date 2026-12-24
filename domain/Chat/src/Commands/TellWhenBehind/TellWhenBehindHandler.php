<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\TellWhenBehind;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatSettings;

/**
 * Saves the setting of the chat.
 */
#[Handles(TellWhenBehindCommand::class)]
final readonly class TellWhenBehindHandler extends CommandHandler
{
    /**
     * Changes the setting for the agent the chat shows.
     */
    public function handle(TellWhenBehindCommand $command): void
    {
        ChatSettings::ofChat($command->chatId)->tellWhenBehind($command->isTold);
    }
}
