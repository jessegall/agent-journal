<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Records\RecordReference;
use Domain\Chat\Models\DockItem;

/**
 * Reads which chats hold a docked card that waits for the user.
 */
final readonly class WaitingChatReader
{
    public function __construct(private RecordCardRegistry $cards) {}

    /**
     * Those of the chats with such a card; one that waited when it was docked and was answered since does not count.
     *
     * @param  list<string>  $inboxIds
     * @return list<string>
     */
    public function idsAmong(array $inboxIds): array
    {
        return DockItem::query()->waitingInAny($inboxIds)->get()
            ->filter(fn (DockItem $item): bool => $this->cards->isWaiting(RecordReference::fromText($item->record)))
            ->map(static fn (DockItem $item): string => $item->inbox_id)
            ->unique()
            ->values()
            ->all();
    }
}
