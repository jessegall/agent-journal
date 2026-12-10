<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\RemoveMemory;

use App\Projects\Exceptions\ModelMissing;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Models\Memory;

/**
 * Removes one of the actor's own memories; another actor's answers as unavailable.
 *
 * @deprecated
 */
final readonly class RemoveMemoryHandler extends MemoryCommandHandler
{
    /**
     * @throws ModelMissing
     */
    public function handle(RemoveMemoryCommand $command): Memory
    {
        $memory = Memory::ownedForUpdate($command->memoryId);

        $memory->delete();

        return $memory;
    }
}
