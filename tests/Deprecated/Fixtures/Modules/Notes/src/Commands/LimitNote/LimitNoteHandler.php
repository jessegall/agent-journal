<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\LimitNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class LimitNoteHandler implements CommandHandler
{
    public function handle(LimitNoteCommand $command): int
    {
        return NoteCommandRecord::record($command->text);
    }
}
