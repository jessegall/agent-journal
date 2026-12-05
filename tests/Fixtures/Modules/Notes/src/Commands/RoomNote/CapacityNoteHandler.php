<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RoomNote;

use App\Bus\Contracts\CommandHandler;
use Illuminate\Database\ConnectionInterface;

final class CapacityNoteHandler implements CommandHandler
{
    public function __construct(private readonly ConnectionInterface $database) {}

    public function handle(CapacityNoteCommand $command): int
    {
        return (int) $this->database->table('module_command_rows')->insertGetId([
            'text' => 'room '.($command->title ?? 'untitled'),
        ]);
    }
}
