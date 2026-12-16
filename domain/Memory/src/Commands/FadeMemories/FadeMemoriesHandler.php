<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Memory\Models\Memory;

#[Handles(FadeMemoriesCommand::class)]
final readonly class FadeMemoriesHandler extends CommandHandler
{
    /**
     * Fades the actor's memories.
     */
    public function handle(FadeMemoriesCommand $command, Actor $actor): void
    {
        $memories = Memory::query()->ofActor($command->actorId)->active()->lockForUpdate()->get()->values()->all();

        Memory::fadeMemoriesOf($actor, $memories);
    }
}
