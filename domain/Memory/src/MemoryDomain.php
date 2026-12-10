<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\CreateMemory\CreateMemoryHandler;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryHandler;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryHandler;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Memory domain: something an agent must still know after its context is compacted, kept while its weight lasts. The one way in for every other part.
 */
final readonly class MemoryDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateMemoryHandler::class,
            UpdateMemoryHandler::class,
            DeleteMemoryHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateMemoryTool::class,
            UpdateMemoryTool::class,
            DeleteMemoryTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['memory' => Memory::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new MemorySearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('memories.index', 'Memories', Icon::Memory),
        );
    }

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
     * Gives the memory with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Memory
    {
        return Memory::query()->withId($id)->firstOrFail();
    }

    /**
     * Every memory, newest number first, for a list page to page.
     *
     * @return Builder<Memory>
     */
    public function listQuery(): Builder
    {
        return Memory::query()->newestNumberFirst();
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
        return $this->commands->dispatch(new UpdateMemoryCommand($actor->getKey(), $memoryId, $data));
    }

    /**
     * Deletes the memory.
     */
    public function delete(Actor $actor, string $memoryId): void
    {
        $this->commands->dispatch(new DeleteMemoryCommand($actor->getKey(), $memoryId));
    }
}
