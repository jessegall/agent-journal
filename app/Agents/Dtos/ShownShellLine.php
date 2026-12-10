<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A shell line as the journal shows it to users: a line that looks like it carries a secret keeps only its first
 * word, followed by "with a private value".
 *
 * @deprecated
 */
final class ShownShellLine extends Dto
{
    private const string SECRET_WORDS = '~token|secret|passw|api[_-]?key|authorization|bearer|credential~i';

    public static function of(string $line): string
    {
        if (self::mentionsSecret($line)) {
            $command = self::firstWord($line);

            return self::hidden($command);
        }

        return $line;
    }

    /**
     * The line shown for a command whose line holds a private value: its name and nothing of the value.
     */
    public static function hidden(string $command): string
    {
        return "{$command} with a private value";
    }

    private static function firstWord(string $line): string
    {
        $trimmed = ltrim($line, " \t\n");
        $withSpaces = str_replace(["\t", "\n"], ' ', $trimmed);

        return explode(' ', $withSpaces, 2)[0];
    }

    private static function mentionsSecret(string $line): bool
    {
        return preg_match(self::SECRET_WORDS, $line) === 1;
    }
}
