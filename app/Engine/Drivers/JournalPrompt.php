<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

/**
 * A prompt the journal gives an agent's program itself, marked at its start so it is never read as the user's words.
 */
final class JournalPrompt
{
    /**
     * What the prompt starts with.
     */
    private const string MARK = '[journal]';

    /**
     * The text as a prompt of the journal.
     */
    public static function of(string $text): string
    {
        return self::MARK." {$text}";
    }

    /**
     * Whether the journal gave the prompt.
     */
    public static function isGiven(string $prompt): bool
    {
        return str_starts_with($prompt, self::MARK);
    }
}
