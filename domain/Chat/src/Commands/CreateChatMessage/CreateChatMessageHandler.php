<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Commands\Concerns\WritesChatMessages;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(CreateChatMessageCommand::class)]
final readonly class CreateChatMessageHandler extends CommandHandler
{
    use WritesChatMessages;

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Stores the message's files and writes the message in one transaction.
     */
    public function handle(CreateChatMessageCommand $command): void
    {
        $this->writeMessage($command->inboxId, $command->data, $command->repliesToMessageId);
    }
}
