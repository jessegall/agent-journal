<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\DropNote;

use App\Deprecated\Bus\Command;

/**
 * Drops a note: it does not implement its group.
 *
 * @extends Command<null>
 */
final readonly class DropNoteCommand extends Command
{
    public function __construct(public string $noteId) {}
}
