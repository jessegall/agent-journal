<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\None;
use App\Engine\Options\Option;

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

    /**
     * The first characters of the commit, or the words for one not known yet.
     *
     * @param  Option<string>  $commit
     * @return string
     */
    public static function shownOf(Option $commit = new None()): string
    {
        $unknownText = __('core.engine.updates.commit_formatter.unknown_commit');

        return $commit->map(self::shortOf(...))->getOrElse($unknownText);
    }
}
