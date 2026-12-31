<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\QueryLimit;
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\RecordReference;
use Domain\Chat\Models\DockItem;

/**
 * Reads which chats wait for the user: for a docked card, or for the notice above their messages.
 */
final readonly class WaitingChatReader
{
    public function __construct(private WaitingRecordReader $waiting, private ChatNoticeReader $notices) {}

    /**
     * Those of the chats that wait: a record docked in them does, or their notice.
     *
     * @param  array<string, list<string>>  $members  the actors in each of the chats, by its id
     * @return list<string>
     */
    public function idsAmong(array $members): array
    {
        $docked = DockItem::query()
            ->openInAny(array_keys($members))
            ->select(['id', 'inbox_id', 'record'])
            ->lazyById(QueryLimit::RECORD_LIMIT)
            ->collect();

        $records = $docked->pluck('record')->unique()->map(RecordReference::fromText(...))->values()->all();

        $waiting = array_map(
            static fn (RecordReference $record): string => $record->toText(),
            $this->waiting->waitingAmong($records),
        );

        $dockedIds = $docked->whereIn('record', $waiting)->pluck('inbox_id')->all();
        $waitingIds = [...$dockedIds, ...$this->notices->waitingAmong($members)];

        return array_values(array_unique($waitingIds));
    }
}
