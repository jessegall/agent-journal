<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDecisions;

use App\Bus\Contracts\CommandHandler;

/**
 * A handler that asks a guard for a verdict, which the rule refuses, then prints through the outside and asks the
 * note itself, which it allows.
 */
final readonly class ArchiveNoteHandler implements CommandHandler
{
    public function __construct(
        private NoteArchiveGuard $guard,
        private NotePrinter $printer,
    ) {}

    public function handle(Note $note): void
    {
        if ($this->guard->canArchive($note) && ! $note->isArchived()) {
            $this->printer->send($note);
        }
    }
}
