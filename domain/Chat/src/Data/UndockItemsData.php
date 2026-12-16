<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;

/**
 * Which cards of a record close: all at once, or, for a close that comes later, only the cards that still show as they
 * did when it was requested, unpinned, by the version each had then.
 */
final class UndockItemsData extends JournalData
{
    /**
     * @param  array<string, int>  $versions
     */
    public function __construct(
        public readonly array $versions = [],
    ) {}

    /**
     * A close of every open card of the record, at once.
     */
    public static function now(): self
    {
        return self::from([]);
    }
}
