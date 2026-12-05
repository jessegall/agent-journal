<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CatchNote;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

#[AtomicChildren('The failing note joins the root\'s attempt on purpose, so its failure fails the root.')]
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
