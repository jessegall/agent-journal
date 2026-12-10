<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\ClearNotes;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class ClearNotesHandler implements CommandHandler
{
    public function handle(ClearNotesCommand $command): void
    {
        NoteCommandRecord::query()->delete();
    }
}
