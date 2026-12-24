<?php

declare(strict_types=1);

namespace Domain\Notes\Events;

/**
 * A note went to another project, or stays without one.
 */
final readonly class NoteMoved implements NoteEvent
{
    public function __construct(public string $noteId, public int $number) {}
}
