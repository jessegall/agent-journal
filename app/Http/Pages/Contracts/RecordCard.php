<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Domains\RootModel;
use App\Http\Data\RecordCardData;

/**
 * The card of one type of record, the same one wherever the record is shown as a card.
 */
interface RecordCard
{
    /**
     * The model of the records the card is for.
     *
     * @return class-string<RootModel>
     */
    public static function recordClass(): string;

    /**
     * The cards of the records with these ids, by record id, read in one go; a record that is gone has none.
     *
     * @param  list<string>  $recordIds
     * @return array<string, RecordCardData>
     */
    public function cardsOf(array $recordIds): array;

    /**
     * Whether the card of the record waits for you, as an unanswered request does, so nothing pushes it out of a dock.
     */
    public function isWaiting(string $recordId): bool;

    /**
     * Whether the card shows only in a conversation that holds a mark of its record, as a request shows only where it
     * was put.
     */
    public static function showsOnlyWhereMarked(): bool;

    /**
     * The event groups that change what the card shows.
     *
     * @return list<class-string>
     */
    public static function invalidatedBy(): array;
}
