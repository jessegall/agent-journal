<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Http\Resolvers;

use Tests\Fixtures\ModelReads\Models\Note;

/**
 * A second resolver of Note with the same name as its own, in another folder: a model keeps one resolver, so this one
 * is found.
 */
final class NoteResolver
{
    public static function modelClass(): string
    {
        return Note::class;
    }
}
