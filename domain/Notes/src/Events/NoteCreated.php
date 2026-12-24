<?php

declare(strict_types=1);

namespace Domain\Notes\Events;

/**
 * A note was created.
 */
final readonly class NoteCreated implements NoteEvent
{
    public function __construct(public string $noteId, public int $number) {}
}
