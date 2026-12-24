<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Chat\Support\RecordCardAuthorReader;
use Domain\Chat\Support\RecordCardRegistry;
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

        return new EntryRecordList($cardsByInbox[$inbox->id], $madeRecords, $this->panels);
    }
}
