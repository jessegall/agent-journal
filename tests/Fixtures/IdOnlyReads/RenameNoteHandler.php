<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdOnlyReads;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Renames its note and reads more of its folder than its id: the check leaves both reads alone.
 */
final readonly class RenameNoteHandler implements CommandHandler
{
    public function __construct(

        #[Bind, Lock]
        private NoteResolver $note,

        #[Bind('folderId')]
        private FolderResolver $folder,

    ) {}

    public function handle(RenameNoteCommand $command): void
    {
        $note = $this->note->resolve();
        $folder = $this->folder->resolve();

        $note->rename($command->title, $folder->id, $folder->name);
    }
}
