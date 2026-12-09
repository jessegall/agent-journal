<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

/**
 * A class no handler is made of: its static method and its trait's are left alone.
 */
final readonly class NoteFormatter
{
    use FormatsNotes;

    public static function titleOf(Note $note): string
    {
        return self::trimmed($note->title);
    }
}
