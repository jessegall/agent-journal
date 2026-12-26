<?php

declare(strict_types=1);

namespace Tests\Fixtures\ListenerRecordWrites\Listeners;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class RemoveShelf
{
    public function handle(Model $record, Command $command, CommandBus $bus): void
    {
        $record->delete();

        $rows = Model::query()->where('room', 'North');
        $rows->exists();
        $rows->delete();
        DB::table('shelves')->delete();

        $bus->dispatch($command);
    }
}
