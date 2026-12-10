<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\DeleteMemory;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Models\Memory;

/**
 * Deletes a memory.
 */
final readonly class DeleteMemoryCommand extends MemoryCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Memory::class)]
        public string $memoryId,
    ) {}
}
