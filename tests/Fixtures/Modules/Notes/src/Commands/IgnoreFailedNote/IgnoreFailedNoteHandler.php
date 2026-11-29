<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Exceptions\CommandRefused;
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
        } catch (CommandRefused) {
            return 0;
        }
    }
}
