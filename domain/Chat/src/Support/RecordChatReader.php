<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * The chats about a record, found by their link to it.
 */
final readonly class RecordChatReader
{
    public function __construct(private LinkReader $links) {}

    /**
     * Whether the chat is one about the record.
     */
    public function isChatOf(RecordReference $record, string $inboxId): bool
    {
        return in_array($inboxId, $this->chatIdsOf($record), true);
    }

    /**
     * The ids of the chats linked to the record: the other end of each link that is a chat.
     *
     * @param  RecordReference  $record
     * @return list<string>
     */
    public function chatIdsOf(RecordReference $record): array
    {
        $inboxIds = [];

        foreach ($this->links->of($record) as $link) {
            $other = $link->source()->is($record) ? $link->target() : $link->source();

            if ($other->isOf(Inbox::class)) {
                $inboxIds[] = $other->id;
            }
        }

        return $inboxIds;
    }
}
