<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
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
final readonly class MemoryStore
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

    /**
     * Every memory, newest number first, for a list page to page.
     *
     * @return ListQuery<Memory>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Memory::query()->newestNumberFirst());
    }

    /**
     * The id of the memory with the number; fails when there is none.
     */
    public function idOfNumber(int $number): string
    {
        return Memory::query()->withNumber($number)->firstOrFail()->id;
    }

    /**
     * The actor's active memories, heaviest first then by number, at most the limit.
     *
     * @return list<Memory>
     */
    public function heaviestMemoriesOf(Actor $actor, int $limit): array
    {
        $memories = Memory::query()->ofActor($actor->getKey())->active()->heaviestFirst()->limit($limit)->get();

        return $memories->values()->all();
    }

    /**
     * How many active memories the actor holds.
     */
    public function activeCountOf(string $actorId): int
    {
        return Memory::query()->ofActor($actorId)->active()->count();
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
            $actor->getKey(),
            $memoryId,
            $data,
        ));
    }

    /**
     * Deletes the memory.
     */
    public function delete(Actor $actor, string $memoryId): void
    {
        $this->commands->dispatch(new DeleteMemoryCommand($actor->getKey(), $memoryId));
    }
}
