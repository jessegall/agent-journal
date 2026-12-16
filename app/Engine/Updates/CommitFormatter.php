<?php

declare(strict_types=1);

namespace App\Engine\Updates;

/**
 * Writes a commit the way the journal shows it.
 */
final class CommitFormatter
{
    /**
     * How many characters of a commit show.
     */
    private const int SHORT_LENGTH = 7;

    /**
     * The first characters of the commit.
     */
    public static function shortOf(string $commit): string
    {
        return substr($commit, 0, self::SHORT_LENGTH);
    }
}
