<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Commands\Concerns\WritesChatMessages;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;
use Generator;

#[Handles(CreateChatMessageCommand::class)]
final readonly class CreateChatMessageHandler extends CommandHandler
{
    use WritesChatMessages;

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Stores the message's files and writes the message in one transaction, and gives back the message.
     *
     * @param  CreateChatMessageCommand  $command
     * @return Generator<int, AtomicCommandBatch, MessageResource, MessageResource>
     */
    public function handle(CreateChatMessageCommand $command): Generator
    {
        $steps = $this->messageSteps($command->inboxId, $command->data, $command->repliesToMessageId);

        return yield $this->atomic($steps);
    }
}
