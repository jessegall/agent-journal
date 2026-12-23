<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Handles(ReplyToChatMarkCommand::class)]
final readonly class ReplyToChatMarkHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the reply and records it on the mark in one transaction; a mark that holds a reply is left alone.
     *
     * @param  ReplyToChatMarkCommand  $command
     * @return Option<ChatMark>
     */
    public function handle(ReplyToChatMarkCommand $command): Option
    {
        $mark = ChatMark::query()->inInbox($command->inboxId)->forRecord($command->record)->option();

        foreach ($mark->filterNot(static fn (ChatMark $shown): bool => $shown->holdsReply()) as $unanswered) {
            $unanswered->assignReplyMessage($this->inboxes->send($command->inboxId, $command->data->body));
        }

        return $mark;
    }
}
