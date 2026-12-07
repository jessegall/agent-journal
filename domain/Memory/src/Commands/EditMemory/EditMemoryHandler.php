<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\EditMemory;

use App\Projects\Exceptions\ModelMissing;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Exceptions\MemoryRevisionChanged;
use Domain\Memory\Models\Memory;

/**
 * Changes one of the actor's own memories; another actor's answers as unavailable.
 */
final readonly class EditMemoryHandler extends MemoryCommandHandler
{
    /**
     * @throws ModelMissing
     * @throws MemoryRevisionChanged
     */
    public function handle(EditMemoryCommand $command): Memory
    {
        $memory = Memory::ownedForUpdate($command->memoryId);

        $expectedRevision = $command->expectedRevision;

        if (! $memory->isAtRevision($expectedRevision)) {
            throw MemoryRevisionChanged::for($memory->id, $expectedRevision, $memory->revision);
        }

        $memory->revise($command->text, $command->weight);

        return $memory;
    }
}
