<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\WeighMemories;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Models\Memory;

#[Handles(WeighMemoriesCommand::class)]
final readonly class WeighMemoriesHandler extends CommandHandler
{
    /**
     * Gives the actor's memories their new weights.
     *
     * @param  Actor  $actor
     * @param  list<Memory>  $memories
     * @param  WeighMemoriesData  $data
     */
    public function handle(Actor $actor, array $memories, WeighMemoriesData $data): void
    {
        Memory::weigh($actor, $memories, $data);
    }
}
