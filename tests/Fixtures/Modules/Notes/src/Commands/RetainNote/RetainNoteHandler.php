<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RetainNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class RetainNoteHandler implements CommandHandler
{
    public function handle(RetainNoteCommand $command): int
    {
        return NoteCommandRecord::record($command->text);
    }
}
