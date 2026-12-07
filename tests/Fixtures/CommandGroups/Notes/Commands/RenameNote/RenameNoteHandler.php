<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote;

use App\Bus\Contracts\CommandHandler;

/**
 * Renames a note without the handler base of its subject.
 */
final readonly class RenameNoteHandler implements CommandHandler
{
    public function handle(RenameNoteCommand $command): void {}
}
