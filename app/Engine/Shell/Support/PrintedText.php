<?php

declare(strict_types=1);

namespace App\Engine\Shell\Support;

use Illuminate\Support\Str;

/**
 * Makes what a program printed fit to keep: a program can print any byte, and end in the middle of a character.
 */
final readonly class PrintedText
{
    /**
     * The text with a question mark for each byte that is no character, and without the null bytes a database refuses.
     */
    public static function clean(string $printed): string
    {
        return Str::remove("\0", mb_scrub($printed, 'UTF-8'));
    }
}
