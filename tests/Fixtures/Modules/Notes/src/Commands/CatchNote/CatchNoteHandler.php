<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CatchNote;

use App\Bus\Contracts\CommandHandler;
use Generator;
use Illuminate\Database\ConnectionInterface;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;

final class CatchNoteHandler implements CommandHandler
{
    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * @return Generator<int, AuditNoteCommand, int, int>
     */
    public function handle(CatchNoteCommand $command): Generator
    {
        $id = (int) $this->database->table('module_command_rows')->insertGetId(['text' => $command->text]);

        try {
            yield new AuditNoteCommand('caught', fails: true);
        } catch (NoteWorkFailed) {
            return $id;
        }

        return $id;
    }
}
