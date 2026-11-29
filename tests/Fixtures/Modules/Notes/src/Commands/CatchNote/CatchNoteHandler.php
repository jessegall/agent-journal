<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CatchNote;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use Generator;
use Illuminate\Database\ConnectionInterface;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;

#[AtomicChildren('The failing note joins the root\'s attempt on purpose, so its failure fences the root.')]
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
