<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\UpdateMemory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Models\Memory;
use Generator;

#[Handles(UpdateMemoryCommand::class)]
final readonly class UpdateMemoryHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Updates the memory with the given changes and marks it in the chat of the run that edited it.
     *
     * @param  Memory  $memory
     * @param  UpdateMemoryData  $data
     * @return Generator<int, MarkMemory, mixed, Memory>
     */
    public function handle(UpdateMemoryCommand $command, Memory $memory, UpdateMemoryData $data): Generator
    {
        $memory->updateWith($data);

        yield new MarkMemory($this->run->origin(), UpdateMemoryTool::class, [$command->memoryId]);

        return $memory;
    }
}
