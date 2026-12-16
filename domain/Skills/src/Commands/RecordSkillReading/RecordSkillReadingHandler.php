<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\RecordSkillReading;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Jobs\MarkSkillRead;
use Generator;

#[Handles(RecordSkillReadingCommand::class)]
final readonly class RecordSkillReadingHandler extends CommandHandler
{
    /**
     * Marks the read in the chat of its run.
     *
     * @param  RecordSkillReadingCommand  $command
     * @return Generator<int, MarkSkillRead, mixed, void>
     */
    public function handle(RecordSkillReadingCommand $command): Generator
    {
        yield new MarkSkillRead($command->origin, $command->id, $command->reading);
    }
}
