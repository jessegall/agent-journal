<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Data\RecordCardData;

/**
 * The card of the records its CardOf names, as a chat and its dock show it, with the event groups after which it is read again as its
 * reload signals.
 */
abstract readonly class RecordCard
{
    /**
     * Whose card it is and what it shows.
     */
    final public function recordClass(): CardOf
    {
        return Reflector::of($this)->attribute(CardOf::class);
    }

    /**
     * The records whose events change the cards of these records: the records themselves, and for a card that also shows
     * other records those too.
     *
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    public function shownRecords(array $records): array
    {
        return $records;
    }

    /**
     * The cards of the records by their ids, read at once; a record that is gone has none.
     *
     * @param  list<string>  $recordIds
     * @return array<string, RecordCardData>
     */
    public function cardsOf(array $recordIds): array
    {
        $dataClass = $this->recordClass()->data;
        $cards = [];

        foreach ($this->recordsOf($recordIds) as $record) {
            $cards[$record->getKey()] = $dataClass::from($record);
        }

        return $cards;
    }

    /**
     * The ids of those records an actor may see by the policy of each; none for a card that does not say.
     *
     * @param  list<string>  $recordIds
     * @param  Actor  $viewer
     * @return list<string>
     */
    public function idsSeenBy(array $recordIds, Actor $viewer): array
    {
        return [];
    }

    /**
     * The records with these ids; a card that shows more than the record's own columns loads it here.
     *
     * @param  list<string>  $recordIds
     * @return iterable<RootModel>
     */
    protected function recordsOf(array $recordIds): iterable
    {
        return $this->recordClass()->model::query()->findMany($recordIds);
    }
}
