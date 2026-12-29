<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatMessageRecordData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * The records the entries of a page show, with where each opens beside the chat.
 */
final readonly class EntryRecordList
{
    /**
     * @param  array<string, RecordCardData>  $cardsByRecord  by the reference of their record
     * @param  array<string, list<RecordReference>>  $madeRecords  what was made of each message, by its id
     * @param  RecordPanelRegistry  $panels
     * @param  list<string>  $withheld  the references of the records the viewer may not see and that have no card
     */
    public function __construct(
        private array $cardsByRecord,
        private array $madeRecords,
        private RecordPanelRegistry $panels,
        private array $withheld = [],
    ) {}

    /**
     * Whether the viewer may not see the record, so not even a line says it was there.
     */
    public function isWithheld(RecordReference $record): bool
    {
        return in_array($record->toText(), $this->withheld, true);
    }

    /**
     * The card of the record; none for one that is gone.
     *
     * @param  RecordReference  $record
     * @return Option<RecordCardData>
     */
    public function cardOf(RecordReference $record): Option
    {
        return Option::fromArraysValue($this->cardsByRecord, $record->toText());
    }

    /**
     * Where the record opens beside the chat; none for one without a place there.
     *
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @return Option<string>
     */
    public function addressOf(string $inboxId, RecordReference $record): Option
    {
        return $this->panels->addressOf($inboxId, $record);
    }

    /**
     * What was made of the message, each a link that opens it beside the chat; a record that is gone or has no place
     * there is left out.
     *
     * @param  MessageContract  $message
     * @return list<ChatMessageRecordData>
     */
    public function madeOf(MessageContract $message): array
    {
        $made = [];
        $records = $this->madeRecords[$message->id] ?? [];

        foreach ($records as $record) {
            foreach ($this->cardOf($record) as $card) {
                foreach ($this->addressOf($message->inboxId, $record) as $address) {
                    $made[] = ChatMessageRecordData::ofCard($card, $address);
                }
            }
        }

        return $made;
    }
}
