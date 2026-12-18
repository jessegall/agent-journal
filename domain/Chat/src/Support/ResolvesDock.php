<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\Models\Process;
use App\Http\RecordCards\Contracts\RecordCardReader;
use Domain\Chat\Dto\CardedRecordTypes;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\InboxSubject;

/**
 * The reads docking a record needs, written once for the commands that dock and the menu that offers it: the open
 * cards of a chat, the card a record already has there, and the chats the record may be docked in.
 */
trait ResolvesDock
{
    /**
     * The record types that have a card, which the chat's open cards are counted among.
     */
    private function cardedTypesOf(RecordCardReader $cards): CardedRecordTypes
    {
        return CardedRecordTypes::from(['types' => $cards->cardedTypes()]);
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
        return DockItem::query()->forRecordIn($inboxId, $record)->option();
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

        $marks = ChatMark::query()->forRecord($record)->get();

        return DockRestriction::ofMarks(true, $marks);
    }
}
