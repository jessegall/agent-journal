<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\AuditNote;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Fixtures\Modules\Notes\Events\NoteAudited;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

final readonly class AuditNoteHandler implements CommandHandler
{
    public function __construct(private Dispatcher $events) {}

    /**
     * @throws NoteWorkFailed when the command asks to fail after its dispatch
     */
    public function handle(AuditNoteCommand $command): int
    {
        $id = NoteCommandRecord::record($command->text);
        $this->events->dispatch(new NoteAudited());

        if ($command->fails) {
            throw NoteWorkFailed::afterItsAudit();
        }

        return $id;
    }
}
