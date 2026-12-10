<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support\Text;

/**
 * The start of a text within a number of bytes, ending in … when the text was longer, so a reader sees it was cut.
 *
 * @deprecated
 */
final class TextPreview
{
    public static function within(string $text, int $bytes): string
    {
        if (self::fitsByteLimit($text, $bytes)) {
            return $text;
        }

        return mb_strcut($text, 0, $bytes - strlen('…')).'…';
    }

    private static function fitsByteLimit(string $text, int $bytes): bool
    {
        return strlen($text) <= $bytes;
    }
}
