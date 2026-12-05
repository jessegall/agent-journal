<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote;

use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteCommand;

final class TwoRoomsNoteHandler implements CommandHandler
{
    /**
     * @return Generator<int, CapacityNoteCommand, int, list<int>>
     */
    public function handle(TwoRoomsNoteCommand $command): Generator
    {
        $first = yield new CapacityNoteCommand($command->first, 'first');
        $second = yield new CapacityNoteCommand($command->second, 'second');

        return [$first, $second];
    }
}
