<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Memory\Commands\CreateMemory\CreateMemoryHandler;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryHandler;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryHandler;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Models\Memory;

/**
 * The Memory domain: something an agent must still know after its context is compacted, kept while its weight lasts. The one way in for every other part.
 */
final readonly class MemoryDomain implements Domain
{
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
}
