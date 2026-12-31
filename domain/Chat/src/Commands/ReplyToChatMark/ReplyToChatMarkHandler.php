<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Collection;

#[Handles(ReplyToChatMarkCommand::class)]
final readonly class ReplyToChatMarkHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the lines of the unanswered marks and records the reply on them; a mark that holds a reply is left alone.
     *
     * @param  ReplyToChatMarkCommand  $command
     * @return list<RecordReference> the records the chat has no mark of
     */
    public function handle(ReplyToChatMarkCommand $command): array
    {
        $subjects = array_map(static fn (RecordNotice $notice): string => $notice->source(), $command->notices);
        $marks = ChatMark::query()->inInbox($command->inboxId)->forRecords($subjects)->get();
        $marked = $marks->map(static fn (ChatMark $mark): string => $mark->subject->get())->all();
        $unanswered = $marks->reject(static fn (ChatMark $mark): bool => $mark->holdsReply());

        $this->reply($command, $unanswered);

        return new Collection($command->notices)
            ->reject(static fn (RecordNotice $notice): bool => in_array($notice->source(), $marked, true))
            ->map(static fn (RecordNotice $notice): RecordReference => $notice->record)
            ->values()
            ->all();
    }

    /**
     * Writes one message with the lines of the records of these marks, if there are any.
     *
     * @param  ReplyToChatMarkCommand  $command
     * @param  Collection<int, ChatMark>  $marks
     */
    private function reply(ReplyToChatMarkCommand $command, Collection $marks): void
    {
        if ($marks->isEmpty()) {
            return;
        }

        $subjects = $marks->map(static fn (ChatMark $mark): string => $mark->subject->get())->all();
        $lines = [];

        foreach ($command->notices as $notice) {
            if (in_array($notice->source(), $subjects, true)) {
                $lines[] = $notice->line;
            }
        }

        $data = ReplyToChatMarkData::new(implode("\n", array_unique($lines)));
        $reply = $this->inboxes->send($command->inboxId, $data->body);

        foreach ($marks as $mark) {
            $mark->assignReplyMessage($reply);
        }
    }
}
