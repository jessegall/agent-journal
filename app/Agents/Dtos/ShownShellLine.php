<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A shell line as the journal shows it to users: a line that looks like it carries a secret keeps only its first
 * word, followed by "with a private value".
 */
final class ShownShellLine extends Dto
{
    private const string SECRET_WORDS = '~token|secret|passw|api[_-]?key|authorization|bearer|credential~i';

    public static function of(string $line): string
    {
        if (preg_match(self::SECRET_WORDS, $line) === 1) {
            return self::hidden(strtok($line, " \t\n"));
        }

        return $line;
    }

    /**
     * The line shown for a program whose line holds a private value: its name and nothing of the value.
     */
    public static function hidden(string $program): string
    {
        return "{$program} with a private value";
    }
}
