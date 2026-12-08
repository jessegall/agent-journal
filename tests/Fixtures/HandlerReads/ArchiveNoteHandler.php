<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerReads;

use App\Bus\Contracts\CommandHandler;

/**
 * A handler the rule refuses twice: it starts a query of its own, and it uses a class that reads a note. Its
 * resolver and the validator it hands the note to are fine.
 */
final readonly class ArchiveNoteHandler implements CommandHandler
{
    /**
     * @param  NoteResolver<Note>  $note
     */
    public function __construct(
        private NoteResolver $note,
        private NoteTitleQuery $titles,
        private NoteTitleValidator $validator,
    ) {}

    public function handle(object $command): void
    {
        $note = $this->note->resolve();
        $this->validator->validate($note);
        $this->titles->titleOf((string) $note->getKey());
        Note::query()->whereKey($note->getKey())->exists();
    }
}
