<?php

declare(strict_types=1);

namespace Domain\Notes\Events;

/**
 * A note changed.
 */
final readonly class NoteUpdated implements NoteEvent
{
    public function __construct(public string $noteId, public int $number) {}
}
