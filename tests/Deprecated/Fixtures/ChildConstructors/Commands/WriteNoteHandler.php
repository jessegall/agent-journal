<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildConstructors\Commands;

use Tests\Fixtures\ChildConstructors\Models\Note;
use Tests\Fixtures\ChildConstructors\Models\NoteLine;

/**
 * Makes a note, which is free, a line through the note, which is right, and two lines by hand, which are found; a
 * static method of the line that makes no row is not found.
 */
final class WriteNoteHandler
{
    public function handle(string $text): int
    {
        $note = Note::write($text);
        $note->createNoteLine($text);

        NoteLine::create($note, $text);
        new NoteLine();

        return NoteLine::lengthOf($text);
    }
}
