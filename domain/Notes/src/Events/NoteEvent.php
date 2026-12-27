<?php

declare(strict_types=1);

namespace Domain\Notes\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Notes\Models\Note;

/**
 * Something happened to a note.
 */
#[PlacedIn(Note::class, 'noteId')]
interface NoteEvent extends BusMessage
{
    /**
     * The number the record goes by.
     */
    public int $number { get; }

    /**
     * The id of the note the event is about.
     */
    public string $noteId { get; }
}
