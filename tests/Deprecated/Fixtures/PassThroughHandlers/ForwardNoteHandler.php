<?php

declare(strict_types=1);

namespace Tests\Fixtures\PassThroughHandlers;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;

/**
 * Only hands its note on to the archiving command: the check reports it.
 */
final readonly class ForwardNoteHandler implements CommandHandler
{
    public function handle(ForwardNoteCommand $command): Generator
    {
        yield new ArchiveNoteCommand($command->noteId, $command->reason);
    }
}
