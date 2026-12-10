<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\CreateMemory;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Data\CreateMemoryData;

/**
 * Creates a memory with the next memory number.
 */
final readonly class CreateMemoryCommand extends MemoryCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreateMemoryData $data,
    ) {}
}
