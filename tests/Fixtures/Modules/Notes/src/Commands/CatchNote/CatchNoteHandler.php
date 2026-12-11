<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CatchNote;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

#[Atomic]
final class CatchNoteHandler implements CommandHandler
{
    /**
     * @return Generator<int, AuditNoteCommand, int, int>
     */
    public function handle(CatchNoteCommand $command): Generator
    {
        $id = NoteCommandRecord::record($command->text);

        try {
            yield new AuditNoteCommand('caught', fails: true);
        } catch (NoteWorkFailed) {
            return $id;
        }

        return $id;
    }
}
