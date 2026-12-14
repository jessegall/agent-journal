<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Concerns;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Chat\Data\CreateChatMessageData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Generator;
use PhpOption\Option;

/**
 * The steps that write a message in a chat: each of its files stored, then the message with the stored files. A handler
 * that uses it takes the inboxes API.
 */
trait WritesChatMessages
{
    /**
     * Stores each file of the message, then writes the message with the stored files.
     *
     * @param  string  $inboxId
     * @param  CreateChatMessageData  $data
     * @param  Option<string>  $repliesToMessageId
     * @return Generator<int, BusMessage, mixed, mixed>
     */
    private function messageSteps(string $inboxId, CreateChatMessageData $data, Option $repliesToMessageId): Generator
    {
        $uploadIds = [];

        foreach ($data->files as $file) {
            $uploadData = CreateUploadData::from(['file' => $file]);

            $upload = yield $this->inboxes->createUploadCommand($inboxId, $uploadData);

            $uploadIds[] = $upload->id;
        }

        $messageData = CreateMessageData::from(['body' => $data->body]);

        return yield $this->inboxes->createMessageCommand($inboxId, $messageData, $repliesToMessageId, $uploadIds);
    }
}
