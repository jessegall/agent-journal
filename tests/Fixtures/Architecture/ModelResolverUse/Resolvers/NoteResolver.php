<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\ModelResolverUse\Resolvers;

use Tests\Fixtures\Architecture\ModelResolverUse\Models\Note;

/**
 * The resolver the fixture model wrongly reads through.
 */
final class NoteResolver
{
    /**
     * The newest note of the same author as the given one.
     */
    public static function newestOf(Note $note): Note
    {
        return $note;
    }
}
