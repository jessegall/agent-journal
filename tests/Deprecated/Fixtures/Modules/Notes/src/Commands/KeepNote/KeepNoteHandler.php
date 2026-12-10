<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\KeepNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class KeepNoteHandler implements CommandHandler
{
    public function handle(KeepNoteCommand $command): int
    {
        return NoteCommandRecord::record($command->text);
    }
}
