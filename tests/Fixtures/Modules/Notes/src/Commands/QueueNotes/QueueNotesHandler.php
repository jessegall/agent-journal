<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\QueueNotes;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\HandlerResult;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final class QueueNotesHandler implements CommandHandler
{
    /**
     * @return HandlerResult<int>
     */
    public function handle(QueueNotesCommand $command): HandlerResult
    {
        $id = NoteCommandRecord::record($command->text);
        $last = array_key_last($command->later);
        $later = array_map(
            fn (string $text, int $location) => new AuditNoteCommand($text, $command->failsLast && $location === $last),
            $command->later,
            array_keys($command->later),
        );

        return HandlerResult::of($id)->then(...$later);
    }
}
