<?php

declare(strict_types=1);

namespace Domain\TestExtension\Events;

/**
 * A note was created.
 */
final readonly class NoteCreated implements NoteEvent
{
    public function __construct(
        public string $noteId,
        public string $actorId,
        public bool $isQuestion = false,
    ) {}
}
