<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

/**
 * Finds the ids of records in a text.
 */
final readonly class RecordedIds
{
    private const string ID = '/(?<![0-9a-z])[0-7][0-9a-hjkmnp-tv-z]{25}(?![0-9a-z])/i';

    /**
     * Every id in the text, in their order.
     *
     * @return list<string>
     */
    public static function in(string $text): array
    {
        preg_match_all(self::ID, $text, $found);

        return $found[0];
    }
}
