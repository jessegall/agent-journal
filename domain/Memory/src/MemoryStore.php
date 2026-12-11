<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;
use PhpOption\Option;

/**
 * The reads and writes of the Memory domain.
 */
final readonly class MemoryStore implements ResourceStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The memory with the id, if there is one.
     *
     * @return Option<Memory>
     */
    public function find(string $id): Option
    {
        return Memory::findById($id);
    }

    /**
     * Returns the memory with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Memory
    {
        return Memory::query()->findOrFail($id);
    }

    // ----------[ Writes ]----------

    /**
     * Creates a memory for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateMemoryData $data): MemoryResource
    {
        return $this->commands->dispatch(new CreateMemoryCommand($actor->getKey(), $data));
    }

    /**
     * Updates the memory and gives back its resource.
     */
    public function update(Actor $actor, string $memoryId, UpdateMemoryData $data): MemoryResource
    {
        return $this->commands->dispatch(new UpdateMemoryCommand(
            $memoryId,
            $data,
        ));
    }

    /**
     * Deletes the memory.
     */
    public function delete(Actor $actor, string $memoryId): void
    {
        $this->commands->dispatch(new DeleteMemoryCommand($memoryId));
    }
}
