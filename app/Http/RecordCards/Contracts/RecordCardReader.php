<?php

declare(strict_types=1);

namespace App\Http\RecordCards\Contracts;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;

/**
 * Reads the cards of records of every type that has one.
 */
interface RecordCardReader
{
    /**
     * The cards of the records, by the text of their reference; a record that is gone or whose type has no card has none.
     *
     * @param  list<RecordReference>  $records
     * @return array<string, RecordCardData>
     */
    public function cardsOf(array $records): array;

    /**
     * Whether the record's card waits for you; a record whose type has no card does not.
     */
    public function isWaiting(RecordReference $record): bool;

    /**
     * Whether the record's card shows only in a conversation that holds a mark of it; a record whose type has no card
     * shows anywhere.
     */
    public function showsOnlyWhereMarked(RecordReference $record): bool;

    /**
     * The record types that have a card.
     *
     * @return list<string>
     */
    public function cardedTypes(): array;
}
