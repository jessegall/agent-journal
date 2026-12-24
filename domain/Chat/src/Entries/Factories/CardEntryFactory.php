<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use Domain\Chat\Data\ChatCardEntryData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\EntryAuthorList;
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
        return $mark->record()->flatMap($this->records->cardOf(...))->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the mark with the card.
     */
    private function entryWith(ChatMark $mark, RecordCardData $card): ChatCardEntryData
    {
        return ChatCardEntryData::from([
            ...$this->authors->valuesOf($mark),
            'text' => $card->title,
            'card' => $card,
            'panelHref' => $mark->record()->flatMap($this->records->addressOf($mark->inbox_id, ?)),
        ]);
    }
}
