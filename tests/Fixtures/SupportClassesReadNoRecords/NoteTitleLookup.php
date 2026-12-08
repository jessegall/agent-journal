<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportClassesReadNoRecords;

/**
 * A support class that reads a note for its callers, which the rule refuses: the title is the note's own answer.
 */
final readonly class NoteTitleLookup
{
    public static function titleOf(string $noteId): string
    {
        return (string) NoteResolver::one($noteId)->resolve()->getAttribute('title');
    }
}
