<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleImplementations;

use Tests\Fixtures\SingleImplementations\Contracts\NoteReader;

/**
 * Reads notes, under a name that says nothing of it.
 */
final class Notebook implements NoteReader
{
    public function read(): string
    {
        return 'a note';
    }
}
