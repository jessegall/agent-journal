<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportClassesReadNoRecords;

/**
 * A leaf the rule allows: it reads a note and hands back only whether the title is set.
 */
final readonly class NoteAccessRule
{
    public static function hasTitle(string $noteId): bool
    {
        return NoteResolver::one($noteId)->resolve()->getAttribute('title') !== '';
    }
}
