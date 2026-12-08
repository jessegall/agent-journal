<?php

declare(strict_types=1);

namespace Tests\Fixtures\SupportClassesReadNoRecords;

use App\Support\Resolver\ModelResolver;

/**
 * The resolver of the notes.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Note>
 */
abstract class NoteResolver extends ModelResolver
{
    public static function modelClass(): string
    {
        return Note::class;
    }
}
