<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\IdOnlyReads;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

final readonly class ForwardNoteHandler implements CommandHandler
{
    public function __construct(

        #[Bind, Lock]
        private NoteResolver $note,

    ) {}

    public function handle(HandOverNoteCommand $command): Generator
    {
        yield new ShareNoteCommand($command->noteId, $command->to);
    }
}
