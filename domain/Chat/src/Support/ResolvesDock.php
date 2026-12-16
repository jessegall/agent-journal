<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\Models\Process;
use App\Http\RecordCards\Contracts\RecordCardReader;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Turns\InboxSubject;
use PhpOption\Option;

/**
 * The reads docking a record needs, written once for the commands that dock and the menu that offers it: the open
 * cards of a chat, the card a record already has there, and the chats the record may be docked in.
 */
trait ResolvesDock
{
    /**
     * The open cards of the chat, of the types that have a card.
     *
     * @param  RecordCardReader  $cards
     * @param  string  $inboxId
     * @return array<int, DockItem>
     */
    private function openItemsIn(RecordCardReader $cards, string $inboxId): array
    {
        return DockItem::query()->openIn($inboxId)->ofCardedTypes($cards->cardedTypes())->get()->all();
    }

    /**
     * The card the record already has in the chat; none when it was never docked there.
     *
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @return Option<DockItem>
     */
    private function existingItemIn(string $inboxId, RecordReference $record): Option
    {
        return DockItem::query()->ofRecordIn($inboxId, $record)->option();
    }

    /**
     * Which chats the record may be docked in: a command only in the chat of the run it ran in, whatever marks it has;
     * another record's marks are read only when its card shows only where it is marked.
     */
    private function restrictionOf(
        RecordCardReader $cards,
        DriverRunStore $runs,
        RecordReference $record,
    ): DockRestriction {
        if ($record->isOf(Process::class)) {
            $runChat = $runs->subjectOfProcess($record->id)->flatMap(InboxSubject::inboxIdOf(...));

            return DockRestriction::onlyIn($runChat);
        }

        if (! $cards->showsOnlyWhereMarked($record)) {
            return DockRestriction::unlimited();
        }

        $marks = ChatMark::query()->ofRecord($record)->get();

        return DockRestriction::ofMarks(true, $marks);
    }
}
