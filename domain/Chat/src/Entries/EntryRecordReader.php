<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Support\RecordCardAuthorReader;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Message;

/**
 * Reads the cards of the records the entries of a chat show.
 */
final readonly class EntryRecordReader
{
    public function __construct(
        private LinkReader $links,
        private RecordCardRegistry $cards,
        private RecordCardAuthorReader $cardAuthors,
        private RecordPanelRegistry $panels,
        private RecordTypeRegistry $types,
        private CurrentActor $current,
        private RecordMomentRegistry $moments,
    ) {}

    /**
     * The records, and those that were made of the messages, with their cards as the chat shows them.
     *
     * @param  InboxContract  $inbox
     * @param  list<RecordReference>  $records
     * @param  list<string>  $messageIds
     * @return EntryRecordList
     */
    public function recordsOf(InboxContract $inbox, array $records, array $messageIds): EntryRecordList
    {
        $madeRecords = $this->links->subjectsOfAll(Message::class, $messageIds);
        $cards = $this->cards->cardsOf([...$records, ...array_merge(...array_values($madeRecords))]);
        $cardsByInbox = $this->cardAuthors->inInboxes($cards, [$inbox]);

        $cardsByRecord = $this->panels->openingBeside($inbox->id, $cardsByInbox[$inbox->id]);
        $withheld = $this->withheldOf($records, $cards);

        return new EntryRecordList($cardsByRecord, $madeRecords, $this->panels, $withheld);
    }

    /**
     * Those of the records without a card that are there and that whoever acts now may not see.
     *
     * @param  list<RecordReference>  $records
     * @param  array<string, RecordCardData>  $cards
     * @return list<string>
     */
    private function withheldOf(array $records, array $cards): array
    {
        $types = $this->types->viewerOnlyTypes();

        // Only these can be closed to a viewer of the chat: the others are not asked for.
        $uncarded = array_values(array_filter(
            $records,
            fn (RecordReference $record): bool => ! array_key_exists($record->toText(), $cards)
                && (in_array($record->type, $types, true) || $this->moments->isDrawn($record)),
        ));

        $hidden = $this->current->acting()
            ->map(fn (Actor $viewer): array => $this->types->hiddenFrom($viewer, $uncarded))
            ->getOrElse([]);

        // One that is gone counts as hidden too, and its line stays to say so.
        return array_map(
            static fn (RootModel $record): string => RecordReference::of($record)->toText(),
            $this->types->findRecords($hidden),
        );
    }
}
