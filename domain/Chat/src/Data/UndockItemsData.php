<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;

/**
 * Which of several cards close: all of them, or, for a close that names versions, only the cards that still show as they
 * did when it was requested, unpinned, by the version each had then.
 */
final class UndockItemsData extends CommandData
{
    /**
     * @param  array<string, int>  $versions
     */
    public function __construct(
        public readonly array $versions = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  array<string, int>  $versions
     * @return static
     */
    public static function new(array $versions = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * A close of every open card of the record, at once.
     */
    public static function now(): self
    {
        return self::new();
    }
}
