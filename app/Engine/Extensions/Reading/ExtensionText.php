<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * Turns a text of the maker of an extension into one plain line.
 */
final class ExtensionText
{
    public const int NAME_LIMIT = 60;

    public const int DESCRIPTION_LIMIT = 300;

    /**
     * The control characters, and the marks that turn the direction of a text or cannot be seen.
     */
    private const string HIDDEN_PATTERN = '~[\x{00}-\x{1F}\x{7F}-\x{9F}\x{061C}\x{200B}-\x{200F}\x{2028}-\x{202E}'
        .'\x{2060}-\x{2069}\x{FEFF}]+~u';

    /**
     * The text on one line of at most the characters; none for a text that is nothing, or is not readable.
     *
     * @param  mixed  $text
     * @param  int  $limit
     * @return Option<string>
     */
    public static function lineOf(mixed $text, int $limit): Option
    {
        if (! is_string($text) || ! mb_check_encoding($text, 'UTF-8')) {
            return new None();
        }

        $line = Str::squish((string) preg_replace(self::HIDDEN_PATTERN, ' ', $text));
        $cut = trim(mb_substr($line, 0, $limit));

        return Option::fromValue($cut)->filter(filled(...));
    }
}
