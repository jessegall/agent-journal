<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Domains\RootModel;
use Domain\Chat\Data\RecordCardData;

/**
 * The card of a type of record, as a chat and its dock show it, with the event groups after which it is read again as its
 * reload signals.
 */
abstract readonly class RecordCard
{
    /**
     * The class of the records it is the card of.
     *
     * @return class-string<RootModel>
     */
    abstract public static function recordClass(): string;

    /**
     * The class of the card's data, made from a record.
     *
     * @return class-string<RecordCardData>
     */
    abstract protected function cardDataClass(): string;

    /**
     * Whether a user can dock the record from its menu.
     */
    public static function isOfferedForDock(): bool
    {
        return false;
    }

    /**
     * Whether the card shows only in a chat that holds a mark of its record, such as a question in the chat it was
     * put in.
     */
    public static function showsOnlyWhereMarked(): bool
    {
        return false;
    }

    /**
     * Whether the record waits for the user.
     */
    public function isWaiting(string $recordId): bool
    {
        return false;
    }

    /**
     * The cards of the records by their ids, read at once; a record that is gone has none.
     *
     * @param  list<string>  $recordIds
     * @return array<string, RecordCardData>
     */
    public function cardsOf(array $recordIds): array
    {
        $dataClass = $this->cardDataClass();
        $cards = [];

        foreach ($this->recordsOf($recordIds) as $record) {
            $cards[$record->getKey()] = $dataClass::from($record);
        }

        return $cards;
    }

    /**
     * The records with these ids; a card that shows more than the record's own columns loads it here.
     *
     * @param  list<string>  $recordIds
     * @return iterable<RootModel>
     */
    protected function recordsOf(array $recordIds): iterable
    {
        return static::recordClass()::query()->findMany($recordIds);
    }
}
