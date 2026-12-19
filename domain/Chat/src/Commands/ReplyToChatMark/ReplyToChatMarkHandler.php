<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxesApi;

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

        $mark->assignReplyMessage($this->inboxes->send($mark->inbox_id, $command->data->body));

        return $mark;
    }
}
