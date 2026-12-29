<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

/**
 * The words a person sends a public copy out under: a title or a caption.
 */
final class ReleaseLabel
{
    public const int CHARACTER_LIMIT = 80;

    /**
     * Control, direction and zero-width characters, and line separators.
     */
    private const string FORBIDDEN = '/[\p{Cc}\p{Cf}\x{2028}\x{2029}\x{034F}\x{115F}\x{1160}\x{3164}\x{FFA0}]/u';

    /**
     * Whether the words can be sent out as they are.
     */
    public static function isPlain(string $words): bool
    {
        return filled($words)
            && mb_strlen($words) <= self::CHARACTER_LIMIT
            && preg_match(self::FORBIDDEN, $words) === 0;
    }

    /**
     * The words when they can be sent out, else the words given in their place.
     */
    public static function orElse(string $words, string $instead): string
    {
        if (self::isPlain($words)) {
            return $words;
        }

        return $instead;
    }
}
