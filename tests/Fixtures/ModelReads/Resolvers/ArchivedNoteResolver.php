<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Resolvers;

use Tests\Fixtures\ModelReads\Models\Note;

/**
 * A second resolver of Note: a model keeps one resolver, so this one is found.
 */
final class ArchivedNoteResolver
{
    public static function modelClass(): string
    {
        return Note::class;
    }
}
