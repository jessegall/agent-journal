<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildConstructions\Models\Concerns\Api;

use Tests\Fixtures\ChildConstructions\Models\Note;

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
