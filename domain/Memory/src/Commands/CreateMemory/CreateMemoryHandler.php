<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\CreateMemory;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Models\Memory;
use Generator;

#[Handles(CreateMemoryCommand::class)]
final readonly class CreateMemoryHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the memory with the next number and marks it in the chat of the run that saved it.
     *
     * @param  Actor  $actor
     * @param  CreateMemoryData  $data
     * @return Generator<int, MarkMemory, mixed, Memory>
     */
    public function handle(Actor $actor, CreateMemoryData $data): Generator
    {
        $memory = Memory::create($actor, $data);

        yield new MarkMemory(CreateMemoryTool::class, [$memory->id], $this->run->origin());

        return $memory;
    }
}
