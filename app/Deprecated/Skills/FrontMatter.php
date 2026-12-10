<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

/**
 * A skill file's front matter, the lines between its opening and closing --- lines, apart from the body below it.
 *
 * @deprecated
 */
final readonly class FrontMatter
{
    private const string BLOCK = '/\A---\n(.*?)\n---\n/s';

    /**
     * The front matter's own lines; empty for a text that opens without one.
     */
    public static function of(string $text): string
    {
        $hasFrontMatter = preg_match(self::BLOCK, $text, $found) === 1;

        if ($hasFrontMatter) {
            return $found[1];
        }

        return '';
    }

    public static function without(string $text): string
    {
        return (string) preg_replace(self::BLOCK, '', $text, 1);
    }
}
