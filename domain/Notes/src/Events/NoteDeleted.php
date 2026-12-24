<?php

declare(strict_types=1);

namespace Domain\Notes\Events;

/**
 * A note was deleted.
 */
final readonly class NoteDeleted implements NoteEvent
{
    public function __construct(public string $noteId, public int $number) {}
}
