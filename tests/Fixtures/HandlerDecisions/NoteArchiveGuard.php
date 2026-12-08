<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDecisions;

/**
 * A class that decides for a handler whether a note may be archived, which the rule refuses.
 */
final readonly class NoteArchiveGuard
{
    public function canArchive(Note $note): bool
    {
        return ! $note->isArchived();
    }
}
