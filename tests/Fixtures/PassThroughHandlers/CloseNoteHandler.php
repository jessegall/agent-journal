<?php

declare(strict_types=1);

namespace Tests\Fixtures\PassThroughHandlers;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;

/**
 * Changes its own note before it yields one command: it does work of its own, so the check leaves it alone.
 */
final readonly class CloseNoteHandler implements CommandHandler
{
    public function __construct(private NoteResolver $note) {}

    public function handle(CloseNoteCommand $command): Generator
    {
        $note = $this->note->resolve();
        $note->close();

        yield new ArchiveNoteCommand($note->id, $command->reason);
    }
}
