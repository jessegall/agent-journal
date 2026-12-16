<?php

declare(strict_types=1);

namespace App\Drivers;

/**
 * Takes the colours and the cursor moves out of what a program printed in a terminal, so its words can be searched.
 */
final class EscapeRemover
{
    /**
     * The escapes.
     */
    private const string ESCAPES = '/\x1b\[[0-9;?]*[A-Za-z]/';

    /**
     * The same text without its escape codes.
     */
    public static function plainTextOf(string $output): string
    {
        return (string) preg_replace(self::ESCAPES, '', $output);
    }
}
