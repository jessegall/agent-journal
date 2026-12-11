<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Closure;
use Throwable;

/**
 * A text a model requires: not empty, and at most its longest length in characters.
 */
final readonly class RequiredText
{
    /**
     * Refuses a text that is empty or longer than the longest length, with the model's own refusal of it.
     *
     * @param  Closure(string): Throwable  $refusal
     */
    public static function assertFits(string $text, int $maxLength, Closure $refusal): void
    {
        if (self::isEmptyOrTooLong($text, $maxLength)) {
            throw $refusal($text);
        }
    }

    /**
     * Whether the text is empty or longer than the most it may hold.
     *
     * @phpstan-assert-if-false !='' $text
     *
     * @return bool
     */
    private static function isEmptyOrTooLong(string $text, int $maxLength): bool
    {
        return $text === '' || mb_strlen($text) > $maxLength;
    }
}
