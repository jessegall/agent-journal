<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildCreations\Models\Concerns\Api;

use Tests\Fixtures\ChildCreations\Models\Note;

/**
 * The generated way a notebook makes its notes.
 */
trait NotebookNoteApi
{
    public function createNote(string $text): Note
    {
        return Note::write($text);
    }
}
