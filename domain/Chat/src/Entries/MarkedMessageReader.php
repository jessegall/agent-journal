<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use Domain\Chat\Entries\Dto\MarkedMessage;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\KnownMembers;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;

/**
 * Reads the messages between agents that the marks of a chat show.
 */
final readonly class MarkedMessageReader
{
    public function __construct(private InboxesApi $inboxes, private KnownMembers $members) {}

    /**
     * The messages of the marks between agents by the id of their mark; one whose message is deleted is left out.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, MarkedMessage>
     */
    public function messagesOf(Collection $marks): array
    {
        $shown = $marks->filter(static fn (ChatMark $mark): bool => $mark->isMessageBox());

        if ($shown->isEmpty()) {
            return [];
        }

        $ids = $shown->map(static fn (ChatMark $mark): string => $mark->firstMessagePosition()->id)->values()->all();
        $messages = $this->inboxes->findMessages(MessageFilters::all()->only($ids)->withQuoteAndFiles());
        $inboxIds = $messages->pluck('inboxId')->unique()->values()->all();
        $members = $this->members->ofInboxes($inboxIds);
        $read = [];

        foreach ($shown as $mark) {
            $message = $messages->get($mark->firstMessagePosition()->id);

            if ($message !== null) {
                $read[$mark->id] = new MarkedMessage($message, $members[$message->inboxId]);
            }
        }

        return $read;
    }
}
