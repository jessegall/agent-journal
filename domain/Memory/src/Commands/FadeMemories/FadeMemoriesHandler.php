<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Memory\Dto\FadedMemory;
use Domain\Memory\Jobs\MarkFadedMemories;
use Domain\Memory\Models\Memory;
use Generator;

#[Handles(FadeMemoriesCommand::class)]
final readonly class FadeMemoriesHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Fades the actor's memories and marks what became of each in the chat of the run.
     *
     * @param  Actor  $actor
     * @return Generator<int, MarkFadedMemories, mixed, void>
     */
    public function handle(Actor $actor): Generator
    {
        $memories = Memory::fadeMemoriesOf($actor);

        if ($memories !== []) {
            yield new MarkFadedMemories(array_map(FadedMemory::fromMemory(...), $memories), $this->run->origin());
        }
    }
}
