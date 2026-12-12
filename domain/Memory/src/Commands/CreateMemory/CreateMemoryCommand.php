<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\CreateMemory;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Data\CreateMemoryData;

/**
 * Creates a memory with the next memory number.
 */
final readonly class CreateMemoryCommand extends MemoryCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateMemoryData $data,
    ) {}
}
