<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\IdOnlyReads;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Lock(NoteResolver::class)]
final readonly class HandOverNoteHandler implements CommandHandler
{
    public function handle(HandOverNoteCommand $command): Generator
    {
        yield new ShareNoteCommand($command->noteId, $command->to);
    }
}
