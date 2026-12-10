<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\EditMemory;

use App\Bus\Attributes\Atomic;
use App\Projects\Exceptions\ModelMissing;
use Domain\Memory\Commands\ReviseMemory\ReviseMemoryCommand;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Exceptions\MemoryRevisionChanged;
use Domain\Memory\Models\Memory;
use Generator;

/**
 * Changes one of the actor's own memories; another actor's answers as unavailable.
 *
 * @deprecated
 */
#[Atomic]
final readonly class EditMemoryHandler extends MemoryCommandHandler
{
    /**
     * @return Generator<int, ReviseMemoryCommand, mixed, Memory>
     *
     * @throws ModelMissing
     * @throws MemoryRevisionChanged
     */
    public function handle(EditMemoryCommand $command): Generator
    {
        $memory = Memory::ownedForUpdate($command->memoryId);

        $expectedRevision = $command->expectedRevision;

        if (! $memory->isAtRevision($expectedRevision)) {
            throw MemoryRevisionChanged::for($memory->id, $expectedRevision, $memory->revision);
        }

        yield new ReviseMemoryCommand($memory->id, $command->text, $command->weight);

        return $memory;
    }
}
