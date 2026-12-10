<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RoomNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class CapacityNoteHandler implements CommandHandler
{
    public function handle(CapacityNoteCommand $command): int
    {
        return NoteCommandRecord::record('room '.($command->title ?? 'untitled'));
    }
}
