<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Marks;

/**
 * Text a chat mark keeps, made safe to store: valid UTF-8, one line of plain spaces, and no longer than its budget in
 * bytes, cut at a whole character with an ellipsis.
 *
 * @deprecated
 */
final readonly class SnapshotText
{
    private const string ELLIPSIS = '…';

    /**
     * The text cleaned and cut to at most this many bytes.
     */
    public static function within(string $text, int $bytes): string
    {
        $valid = mb_scrub($text, 'UTF-8');
        $spaced = preg_replace('/[\p{Cc}\p{Z}]+/u', ' ', $valid) ?? $valid;
        $clean = trim($spaced);

        if (self::fitsByteLimit($clean, $bytes)) {
            return $clean;
        }

        $capacity = $bytes - strlen(self::ELLIPSIS);

        return mb_strcut($clean, 0, $capacity, 'UTF-8').self::ELLIPSIS;
    }

    private static function fitsByteLimit(string $clean, int $bytes): bool
    {
        return strlen($clean) <= $bytes;
    }
}
