<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\NotifyWhenBehind;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatSettings;

/**
 * Saves the setting of the chat.
 */
#[Handles(NotifyWhenBehindCommand::class)]
final readonly class NotifyWhenBehindHandler extends CommandHandler
{
    /**
     * Changes the setting for the agent the chat shows.
     */
    public function handle(NotifyWhenBehindCommand $command): void
    {
        ChatSettings::ofChat($command->chatId)->notifyWhenBehind($command->isNotified);
    }
}
