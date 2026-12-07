<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildCreations\Handlers;

use Tests\Fixtures\ChildCreations\Models\Note;

/**
 * Makes a note itself instead of through its notebook, and copies one, which the generated API never does.
 */
final class NoteWriter
{
    public function write(): Note
    {
        $note = Note::write('text');

        return Note::copyOf($note, 'copy');
    }
}
