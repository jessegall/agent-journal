<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PostChatMessage;

use App\Bus\Attributes\AtomicChildren;
use App\Messages\Commands\AttachUploads\AttachUploadsCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Commands\StoreUpload\StoreUploadCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

/**
 * Keeps each attached file as the sender's upload, sends the message, and gives it the uploads, in one transaction.
 */
#[AtomicChildren('A message and the files sent with it are kept together or not at all.')]
final readonly class PostChatMessageHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, StoreUploadCommand|SendMessageCommand|AttachUploadsCommand, string, string>
     */
    public function handle(PostChatMessageCommand $command): Generator
    {
        $uploadIds = [];

        foreach ($command->files as $file) {
            $uploadIds[] = yield new StoreUploadCommand($file);
        }

        $messageId = yield new SendMessageCommand($command->inboxId, $command->body, $command->targetMessageNumber);

        if ($uploadIds !== []) {
            yield new AttachUploadsCommand($messageId, $uploadIds);
        }

        return $messageId;
    }
}
