<?php

declare(strict_types=1);

namespace Domain\Notes\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Notes\Models\Note;
use Override;

/**
 * A note was deleted.
 */
final readonly class NoteDeleted implements NoteEvent, RecordDeletedEvent
{
    public function __construct(public string $noteId, public int $number) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Note::class, $this->noteId);
    }
}
