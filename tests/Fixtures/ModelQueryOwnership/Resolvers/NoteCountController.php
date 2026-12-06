<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelQueryOwnership\Resolvers;

use Tests\Fixtures\ModelQueryOwnership\Note;

/**
 * A class in a Resolvers folder that is no resolver: its folder does not admit its query.
 */
final class NoteCountController
{
    public function count(): int
    {
        return Note::query()->count();
    }
}
