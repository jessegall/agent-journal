<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\UpdateMemory;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Models\Memory;

/**
 * Changes a memory.
 */
final readonly class UpdateMemoryCommand extends MemoryCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Memory::class)]
        public string $memoryId,
        public UpdateMemoryData $data,
    ) {}
}
