<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\WeighMemories;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Models\Memory;

/**
 * Gives several memories of the actor a new weight each.
 *
 * @extends MemoryCommand<void>
 */
final readonly class WeighMemoriesCommand extends MemoryCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  list<string>  $memories  the ids of the memories
     * @param  WeighMemoriesData  $data
     */
    public function __construct(
        #[Target(Memory::class)]
        public array $memories,
        public WeighMemoriesData $data,
    ) {}
}
