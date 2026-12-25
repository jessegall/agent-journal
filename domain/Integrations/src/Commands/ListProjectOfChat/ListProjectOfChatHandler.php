<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ListProjectOfChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\ChatProject;

#[Handles(ListProjectOfChatCommand::class)]
final readonly class ListProjectOfChatHandler extends CommandHandler
{
    /**
     * Keeps the project of the chat, and lists its repository when it has one.
     */
    public function handle(ListProjectOfChatCommand $command): void
    {
        $given = ChatProject::create($command->inboxId, $command->projectId, $command->userId);

        foreach ($command->repository as $address) {
            $given->listRepository($address);
        }
    }
}
