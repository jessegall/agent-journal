<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Support\ChatCatalogue;

final readonly class RenameChatHandler extends ChatCommandHandler
{
    public function __construct(private ChatCatalogue $chats) {}

    public function handle(RenameChatCommand $command): void
    {
        $chat = $this->chats->lockForEdit($command->inboxId);
        $chat->rename($command->name);
    }
}
