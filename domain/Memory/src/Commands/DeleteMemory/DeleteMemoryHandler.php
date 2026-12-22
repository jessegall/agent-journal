<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\DeleteMemory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Models\Memory;
use Generator;

#[Handles(DeleteMemoryCommand::class)]
final readonly class DeleteMemoryHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Deletes the memory and marks its number in the chat of the run that did it.
     *
     * @param  DeleteMemoryCommand  $command
     * @param  Memory  $memory
     * @return Generator<int, MarkMemory, mixed, void>
     */
    public function handle(DeleteMemoryCommand $command, Memory $memory): Generator
    {
        $memory->delete();

        yield new MarkMemory(
            DeleteMemoryTool::class,
            [$command->memoryId],
            $this->run->origin(),
            new Some($memory->number),
        );
    }
}
