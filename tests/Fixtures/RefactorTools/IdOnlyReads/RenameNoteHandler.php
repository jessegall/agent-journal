<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\IdOnlyReads;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class RenameNoteHandler implements CommandHandler
{
    public function __construct(

        #[Bind, Lock]
        private NoteResolver $note,

    ) {}

    public function handle(RenameNoteCommand $command): void
    {
        $note = $this->note->resolve();

        $note->renameTo($command->title);
    }
}
