<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use LogicException;

/**
 * Refuses a journal in which two classes make the card, or the items of the tab, of one type of record.
 */
final class RecordCardConflict extends LogicException
{
    /**
     * Refuses the second card of a type.
     */
    public static function twoCards(string $record, string $first, string $second): self
    {
        return new self("{$record} has a card of both {$first} and {$second}: give it one card.");
    }

    /**
     * Refuses the second class that gives the items of a type.
     */
    public static function twoItemSources(string $record, string $first, string $second): self
    {
        return new self("{$record} has its items from both {$first} and {$second}: let one class give them.");
    }
}
