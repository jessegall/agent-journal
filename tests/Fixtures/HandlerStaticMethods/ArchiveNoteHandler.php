<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

use App\Support\Resolver\Attributes\Scoped;
use Closure;

/**
 * A handler with a static method of its own, found, and a narrowing its #[Scoped] names, left alone.
 */
#[Scoped(Note::class, self::ofArchive(...))]
final readonly class ArchiveNoteHandler extends NoteCommandHandler
{
    use LabelsNotes;
    use ResolvesNotes;

    public function handle(ArchiveNoteCommand $command): void
    {
        foreach ($this->notesOf($command->noteIds) as $note) {
            if (self::isArchivable($note)) {
                $note->archive();
            }
        }
    }

    public static function ofArchive(ArchiveNoteCommand $command): Closure
    {
        return static fn ($query) => $query->inArchive($command->archiveId);
    }

    private static function isArchivable(Note $note): bool
    {
        return ! $note->isArchived();
    }
}
