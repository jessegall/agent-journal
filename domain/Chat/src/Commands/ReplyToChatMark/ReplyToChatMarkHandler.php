<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Handles(ReplyToChatMarkCommand::class)]
final readonly class ReplyToChatMarkHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the reply and records it on the marks in one transaction; a mark that holds a reply is left alone.
     */
    public function handle(ReplyToChatMarkCommand $command): void
    {
        $subjects = array_map(static fn (RecordReference $record): string => $record->toText(), $command->records);
        $marks = ChatMark::query()->inInbox($command->inboxId)->forRecords($subjects)->get();
        $unanswered = $marks->reject(static fn (ChatMark $mark): bool => $mark->holdsReply());

        if ($unanswered->isEmpty()) {
            return;
        }

        $reply = $this->inboxes->send($command->inboxId, $command->data->body);

        foreach ($unanswered as $mark) {
            $mark->assignReplyMessage($reply);
        }
    }
}
