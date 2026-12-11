<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Generator;
use Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand;

final class IgnoreFailedNoteHandler implements CommandHandler
{
    /**
     * @return Generator<int, RefuseNoteCommand, int, int>
     */
    public function handle(IgnoreFailedNoteCommand $command): Generator
    {
        try {
            return yield new RefuseNoteCommand($command->text);
        } catch (NoteRefused) {
            return 0;
        }
    }
}
