<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Notes\Commands\RoomNote\CapacityNoteCommand;

final class TwoRoomsNoteHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, CapacityNoteCommand, int, list<int>>
     */
    public function handle(TwoRoomsNoteCommand $command): Generator
    {
        $first = (yield from $this->child(new CapacityNoteCommand($command->first, 'first')))->get();
        $second = (yield from $this->child(new CapacityNoteCommand($command->second, 'second')))->get();

        return [$first, $second];
    }
}
