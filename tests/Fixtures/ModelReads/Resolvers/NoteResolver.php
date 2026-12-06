<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Resolvers;

use Tests\Fixtures\ModelReads\Models\Note;

/**
 * Reads the records of Note.
 */
final class NoteResolver
{
    public static function modelClass(): string
    {
        return Note::class;
    }
}
