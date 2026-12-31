<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\PageMemory;
use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\RecordCardReader;
use Override;

/**
 * Reads the cards the viewer may see, the records of each type at once.
 */
final readonly class SeenRecordCardReader implements RecordCardReader
{
    public function __construct(private RecordCardRegistry $cards, private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(array $records, Actor $viewer): array
    {
        $asked = self::askedOf($records);
        // What one card's source reads for all of its records is kept until the cards are made.
        $cards = $this->page->during(fn (): array => $this->cards->cardsSeenBy($asked, $viewer));
        $shown = [];

        foreach ($asked as $record) {
            $reference = $record->toText();

            if (array_key_exists($reference, $cards)) {
                $shown[] = $cards[$reference];
            }
        }

        return $shown;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function eventsOf(array $records): array
    {
        return $this->cards->eventsOf(self::askedOf($records));
    }

    /**
     * The references that are read, each once.
     *
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    private static function askedOf(array $records): array
    {
        $first = array_slice($records, 0, self::RECORD_LIMIT);
        $byReference = [];

        foreach ($first as $record) {
            $byReference[$record->toText()] = $record;
        }

        return array_values($byReference);
    }
}
