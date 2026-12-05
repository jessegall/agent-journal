<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\QueueNotes;

use App\Bus\Results\HandlerResult;
use App\Bus\Contracts\CommandHandler;
use Illuminate\Database\ConnectionInterface;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;

final class QueueNotesHandler implements CommandHandler
{
    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * @return HandlerResult<int>
     */
    public function handle(QueueNotesCommand $command): HandlerResult
    {
        $id = (int) $this->database->table('module_command_rows')->insertGetId(['text' => $command->text]);
        $last = array_key_last($command->later);
        $later = array_map(
            fn (string $text, int $location) => new AuditNoteCommand($text, $command->failsLast && $location === $last),
            $command->later,
            array_keys($command->later),
        );

        return HandlerResult::of($id)->then(...$later);
    }
}
