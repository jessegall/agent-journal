<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessOrigin;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Dto\CardSupport;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Contracts\UserChats;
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
    private function cardedTypesOf(RecordCardRegistry $cards): CardSupport
    {
        return new CardSupport($cards->cardedTypes());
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
     * Which chats the record may be docked in: a process only in the chat in which a user sees it,
     * whatever marks it has; another record's marks are read only when its card shows only where it is marked.
     */
    private function restrictionOf(
        RecordCardRegistry $cards,
        ProcessReader $processes,
        UserChats $chats,
        RecordReference $record,
    ): DockRestriction {
        if ($record->isOf(Process::class)) {
            $shownChat = $processes->originOf($record->id)->flatMap(
                static fn (ProcessOrigin $origin): Option => $chats->shownFor(
                    $origin->actorId,
                    InboxSubject::inboxIdOf($origin->subject),
                ),
            );

            return DockRestriction::onlyIn($shownChat);
        }

        if (! $cards->showsOnlyWhereMarked($record)) {
            return DockRestriction::unlimited();
        }

        $markInboxIds = ChatMark::query()->forRecord($record)->textsOf('inbox_id');

        return new DockRestriction(true, $markInboxIds);
    }
}
