<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Records\RecordReference;
use Domain\Chat\Models\DockItem;

/**
 * Reads which chats wait for the user: for a docked card, or for the notice above their messages.
 */
final readonly class WaitingChatReader
{
    public function __construct(private RecordCardRegistry $cards, private ChatNoticeReader $notices) {}

    /**
     * Those of the chats that wait; a card that waited when it was docked and was answered since does not count.
     *
     * @param  list<string>  $inboxIds
     * @return list<string>
     */
    public function idsAmong(array $inboxIds): array
    {
        $dockedIds = DockItem::query()->waitingInAny($inboxIds)->get()
            ->filter(fn (DockItem $item): bool => $this->cards->isWaiting(RecordReference::fromText($item->record)))
            ->map(static fn (DockItem $item): string => $item->inbox_id)
            ->all();

        $waitingIds = [...$dockedIds, ...$this->notices->waitingAmong($inboxIds)];

        return array_values(array_unique($waitingIds));
    }
}
