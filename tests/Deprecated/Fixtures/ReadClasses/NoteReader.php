<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReadClasses;

use Tests\Fixtures\ModelQueryOwnership\Note;

/**
 * A reader that reads notes itself: a read that should be a resolver.
 */
final class NoteReader
{
    public function count(): int
    {
        return Note::query()->count();
    }
}
