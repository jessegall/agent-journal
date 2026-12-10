<?php

declare(strict_types=1);

namespace Tests\Fixtures\PassThroughHandlers;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;

/**
 * Hands a note over as two steps, neither of which alone is the action: the check leaves it alone.
 */
final readonly class HandOverNoteHandler implements CommandHandler
{
    public function handle(HandOverNoteCommand $command): Generator
    {
        yield new ShareNoteCommand($command->noteId, $command->to);
        yield new UnshareNoteCommand($command->noteId, $command->from);
    }
}
