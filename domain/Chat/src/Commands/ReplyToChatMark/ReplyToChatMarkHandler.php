<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(ReplyToChatMarkCommand::class)]
final readonly class ReplyToChatMarkHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the reply and records it on the mark in one transaction; a mark that holds a reply is left alone.
     */
    public function handle(ReplyToChatMarkCommand $command, ChatMark $mark): ChatMark
    {
        if ($mark->holdsReply()) {
            return $mark;
        }

        $written = $this->inboxes->createMessage($mark->inbox_id, body: $command->data->body);
        $message = $this->inboxes->messageOf($mark->inbox_id, $written->id);

        $mark->assignReplyMessage($message);

        return $mark;
    }
}
