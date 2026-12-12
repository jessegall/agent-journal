<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\WeighMemories;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Models\Memory;

/**
 * Gives several memories of the actor a new weight each.
 */
final readonly class WeighMemoriesCommand extends MemoryCommand implements AuthenticatedCommand
{
    /**
     * @param  list<string>  $memories  the ids of the memories
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Memory::class)]
        public array $memories,
        public WeighMemoriesData $data,
    ) {}
}
