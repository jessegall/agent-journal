<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdOnlyReads;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Reads its note only for the id its command already holds: the check finds the read.
 */
final readonly class HandOverNoteHandler implements CommandHandler
{
    public function __construct(

        #[Bind, Lock]
        private NoteResolver $note,

    ) {}

    public function handle(HandOverNoteCommand $command): Generator
    {
        $note = $this->note->resolve();

        yield new ShareNoteCommand($note->id, $command->to);
        yield new UnshareNoteCommand($note->id, $command->from);
    }
}
