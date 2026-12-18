<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandedReads;

use App\Engine\Bus\CommandHandler;

final readonly class MarkHandler extends CommandHandler
{
    public function handle(MarkCommand $command, Mark $mark): Mark
    {
        $newer = Mark::query()->newerThan($command->since)->option();
        $mark->skipTo($newer);

        $parent = Mark::query()->whereKey($command->parentId)->firstOrFail();
        $latest = Mark::query()->newestFirst()->option();

        Mark::recordUnder($parent, $command->write);
        Note::create($latest);

        $previous = Mark::withOccurrence($mark->occurrence)->option();
        $mark->follow($previous);

        $written = Mark::query()->withOccurrence($command->write->occurrence)->option();

        return Mark::recordOnce($command->write, $written);
    }
}
