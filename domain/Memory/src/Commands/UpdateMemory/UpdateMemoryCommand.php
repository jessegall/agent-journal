<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\UpdateMemory;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;

/**
 * Changes a memory.
 *
 * @extends MemoryCommand<MemoryResource>
 */
#[PageCommand]
#[Policy(Memory::class, Authorize::Update)]
final readonly class UpdateMemoryCommand extends MemoryCommand
{
    public function __construct(
        #[Target(Memory::class)]
        public string $memoryId,
        public UpdateMemoryData $data,
    ) {}
}
