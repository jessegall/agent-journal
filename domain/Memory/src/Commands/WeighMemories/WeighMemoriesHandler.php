<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\WeighMemories;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Jobs\MarkMemory;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\Models\Memory;
use Generator;

#[Handles(WeighMemoriesCommand::class)]
final readonly class WeighMemoriesHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Gives the actor's memories their new weights and marks how many it weighed in the chat of the run that did it.
     *
     * @param  Actor  $actor
     * @param  list<Memory>  $memories
     * @param  WeighMemoriesData  $data
     * @return Generator<int, MarkMemory, mixed, void>
     */
    public function handle(Actor $actor, array $memories, WeighMemoriesData $data): Generator
    {
        $memoryIds = Memory::weigh($actor, $memories, $data);

        yield new MarkMemory(WeighMemoriesTool::class, $memoryIds, $this->run->origin());
    }
}
