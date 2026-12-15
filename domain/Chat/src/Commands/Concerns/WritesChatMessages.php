<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Concerns;

use Domain\Chat\Data\CreateChatMessageData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Resources\MessageResource;
use PhpOption\Option;

/**
 * The steps that write a message in a chat: each of its files stored, then the message with the stored files. A handler
 * that uses it takes the inboxes API.
 */
trait WritesChatMessages
{
    /**
     * Stores each file of the message, then writes the message with the stored files, and gives back the message.
     *
     * @param  string  $inboxId
     * @param  CreateChatMessageData  $data
     * @param  Option<string>  $repliesToMessageId
     * @return MessageResource
     */
    private function writeMessage(
        string $inboxId,
        CreateChatMessageData $data,
        Option $repliesToMessageId,
    ): MessageResource {
        $uploadIds = [];

        foreach ($data->files as $file) {
            $uploadData = CreateUploadData::from(['file' => $file]);

            $upload = $this->inboxes->createUpload($inboxId, $uploadData);

            $uploadIds[] = $upload->id;
        }

        $messageData = CreateMessageData::from(['body' => $data->body]);

        foreach ($repliesToMessageId as $repliedMessageId) {
            return $this->inboxes->createReply($inboxId, $repliedMessageId, $messageData, $uploadIds);
        }

        return $this->inboxes->createMessage($inboxId, $messageData, $uploadIds);
    }
}
