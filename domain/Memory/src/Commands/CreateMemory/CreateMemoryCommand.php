<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\CreateMemory;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Resources\MemoryResource;

/**
 * Creates a memory with the next memory number.
 *
 * @extends MemoryCommand<MemoryResource>
 */
final readonly class CreateMemoryCommand extends MemoryCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateMemoryData $data,
    ) {}
}
