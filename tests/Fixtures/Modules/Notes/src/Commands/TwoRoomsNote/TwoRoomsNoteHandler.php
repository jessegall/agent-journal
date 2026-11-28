<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote;

use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Notes\Commands\RoomNote\RoomNoteCommand;

final class TwoRoomsNoteHandler implements CommandHandler
{
    /**
     * @return Generator<int, RoomNoteCommand, int, list<int>>
     */
    public function handle(TwoRoomsNoteCommand $command): Generator
    {
        $first = yield new RoomNoteCommand($command->first, 'first');
        $second = yield new RoomNoteCommand($command->second, 'second');

        return [$first, $second];
    }
}
