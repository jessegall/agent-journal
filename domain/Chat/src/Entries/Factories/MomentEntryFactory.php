<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatMomentEntryData;
use Domain\Chat\Data\RecordMomentData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryRecordList;
use Domain\Chat\Models\ChatMark;
use Override;

/**
 * Makes the entry of each mark of a record that its own domain draws.
 */
final readonly class MomentEntryFactory implements MarkEntryFactory
{
    /**
     * @param  EntryAuthorList  $authors
     * @param  EntryRecordList  $records
     * @param  array<string, RecordMomentData>  $moments  by the reference of their record
     */
    public function __construct(
        private EntryAuthorList $authors,
        private EntryRecordList $records,
        private array $moments,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<ChatMomentEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return $mark->record()
            ->flatMap(
                fn (RecordReference $record): Option => Option::fromArraysValue($this->moments, $record->toText()),
            )
            ->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the mark with what the domain of its record draws.
     */
    private function entryWith(ChatMark $mark, RecordMomentData $moment): ChatMomentEntryData
    {
        $subject = RecordReference::fromText($moment->about);

        return ChatMomentEntryData::from([
            ...$this->authors->valuesOf($mark),
            'text' => $moment->label,
            'moment' => $moment,
            'href' => $this->records->addressOf($mark->inbox_id, $subject),
        ]);
    }
}
