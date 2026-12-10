<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\WriteNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class WriteNoteHandler implements CommandHandler
{
    public function handle(WriteNoteCommand $command): int
    {
        return NoteCommandRecord::record($command->text);
    }
}
