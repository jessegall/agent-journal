<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Memory domain.
 */
final readonly class MemoryApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The memory with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<MemoryResource>
     */
    public function find(string $id): Option
    {
        return Memory::findById($id)->map(static fn (Memory $memory): MemoryResource => $memory->asResource());
    }

    /**
     * Returns the memory with the id, and fails when there is none.
     */
    public function findOrFail(string $id): MemoryResource
    {
        return Memory::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a memory for the actor and gives back its resource.
     */
    public function create(string $text, int $weight): MemoryResource
    {
        $data = CreateMemoryData::from([
            'text' => $text,
            'weight' => $weight,
        ]);

        return $this->commands->dispatch(new CreateMemoryCommand($data));
    }

    /**
     * Updates the memory and gives back its resource.
     */
    public function update(
        string $memoryId,
        string|Optional $text = new Optional(),
        int|Optional $weight = new Optional(),
        MemoryStatus|Optional $status = new Optional(),
    ): MemoryResource {
        $data = UpdateMemoryData::from([
            'text' => $text,
            'weight' => $weight,
            'status' => $status,
        ]);

        return $this->commands->dispatch(new UpdateMemoryCommand($memoryId, $data));
    }

    /**
     * Deletes the memory.
     */
    public function delete(string $memoryId): void
    {
        $this->commands->dispatch(new DeleteMemoryCommand($memoryId));
    }
}
