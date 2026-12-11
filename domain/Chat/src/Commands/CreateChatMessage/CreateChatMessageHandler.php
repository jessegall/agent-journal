<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Resources\MessageResource;
use Generator;

#[Handles(CreateChatMessageCommand::class)]
final readonly class CreateChatMessageHandler extends CommandHandler
{
    /**
     * Stores the message's files and writes the message in one transaction, and gives back the message.
     *
     * @return Generator<int, AtomicCommandBatch, MessageResource, MessageResource>
     */
    public function handle(CreateChatMessageCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command));
    }

    /**
     * Stores each file of the message, then writes the message with the stored files.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(CreateChatMessageCommand $command): Generator
    {
        $uploadIds = [];

        foreach ($command->data->files as $file) {
            $upload = yield new CreateUploadCommand($command->actorId, $command->inboxId, new CreateUploadData($file));
            $uploadIds[] = $upload->id;
        }

        $answersMessageId = $command->answersMessageId->getOrElse(null);
        $message = new CreateMessageData($command->data->body, $answersMessageId, $uploadIds);

        yield new CreateMessageCommand($command->actorId, $command->inboxId, $message);
    }
}
