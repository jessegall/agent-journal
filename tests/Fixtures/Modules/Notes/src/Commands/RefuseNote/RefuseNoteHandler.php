<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RefuseNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class RefuseNoteHandler implements CommandHandler
{
    public function handle(RefuseNoteCommand $command): int
    {
        NoteCommandRecord::record($command->text);

        throw NoteRefused::because('Notes are closed for now.');
    }
}
