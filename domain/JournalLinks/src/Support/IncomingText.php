<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

/**
 * Takes out of a text of another journal what this one would read as its own marks: the line that says who wrote a
 * message, and the token of a key.
 */
final class IncomingText
{
    /**
     * Each mark with what stands in its place.
     */
    private const array MARKS = [
        '/\[(?=\s*(?:inbox|message|reply)\s*=)/i' => '(',
        '/!\[(?=\s*(?:reply:|\[important\]\]))/i' => '(',
        '/\[\[\w+:[0-9a-z]{26}\]\]/i' => '[key]',
        '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' => '',
    ];

    /**
     * The words as this journal keeps them; nothing for what is no text.
     */
    public static function of(mixed $given): string
    {
        if (! is_string($given) || ! mb_check_encoding($given, 'UTF-8')) {
            return '';
        }

        return (string) preg_replace(array_keys(self::MARKS), array_values(self::MARKS), $given);
    }
}
