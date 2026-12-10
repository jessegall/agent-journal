<?php

declare(strict_types=1);

namespace Tests\Fixtures\SharedPrefixNames;

/**
 * A class whose name already says note, so a parameter that starts with note drops the word.
 */
final class NoteLabeler
{
    /**
     * @param  string  $noteTitle  the title to show
     */
    public function label(string $noteTitle): string
    {
        return strtoupper($noteTitle);
    }
}
