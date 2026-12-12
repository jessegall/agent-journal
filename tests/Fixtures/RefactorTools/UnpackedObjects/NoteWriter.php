<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\UnpackedObjects;

/**
 * Writes notes, handing a private method the properties of one note instead of the note.
 */
final class NoteWriter
{
    private string $prefix = '-';

    /**
     * The note as one line.
     */
    public function write(Note $note): string
    {
        return $this->lineOf($note->title, $note->body).$this->framed($this->prefix, $note->title);
    }

    /**
     * The title and body on one line.
     *
     * @param  string  $title  the note's title
     */
    private function lineOf(string $title, string $body): string
    {
        return "{$title}: {$body}";
    }

    /**
     * The text framed by the mark.
     */
    private function framed(string $mark, string $text): string
    {
        return $mark.$text.$mark;
    }
}

/**
 * A note with its title and body.
 */
final class Note
{
    public string $title = 'Title';

    public string $body = 'Body';
}
