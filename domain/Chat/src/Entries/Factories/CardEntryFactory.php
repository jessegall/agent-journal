<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatCardEntryData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryQuote;
use Domain\Chat\Entries\EntryRecordList;
use Domain\Chat\Models\ChatMark;
use Override;

/**
 * Makes the entry of each mark of a record that has a card.
 */
final readonly class CardEntryFactory implements MarkEntryFactory
{
    public function __construct(private EntryAuthorList $authors, private EntryRecordList $records) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<ChatCardEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        foreach ($mark->record() as $record) {
            return $this->records->cardOf($record)->map($this->entryWith($mark, $record, ?));
        }

        return new None();
    }

    /**
     * The entry of the mark with the card.
     */
    private function entryWith(ChatMark $mark, RecordReference $record, RecordCardData $card): ChatCardEntryData
    {
        return ChatCardEntryData::from([
            ...$this->authors->valuesOf($mark),
            'text' => $card->title,
            'card' => $card,
            'panelHref' => $this->records->addressOf($mark->inbox_id, $record),
            'quote' => EntryQuote::ofCard($card, $record),
        ]);
    }
}
