<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateMarkReply;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(CreateMarkReplyCommand::class)]
final readonly class CreateMarkReplyHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the reply and records it on the mark in one transaction; a mark that holds a reply is left alone.
     */
    public function handle(CreateMarkReplyCommand $command, ChatMark $mark): ChatMark
    {
        if ($mark->holdsReply()) {
            return $mark;
        }

        $written = $this->inboxes->createMessage($mark->inbox_id, CreateMessageData::from(['body' => $command->data->body]));
        $message = $this->inboxes->messageOf($mark->inbox_id, $written->id);

        $mark->recordReply($message);

        return $mark;
    }
}
