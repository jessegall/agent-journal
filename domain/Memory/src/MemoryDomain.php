<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\Models\Memory;
use Domain\Memory\States\MemoryRootState;

/**
 * The Memory domain: text an agent needs after its context is compacted, kept while its weight lasts.
 */
final readonly class MemoryDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
        ];
    }

    public function commands(): array
    {
        return [
            CreateMemoryCommand::class,
            UpdateMemoryCommand::class,
            DeleteMemoryCommand::class,
            WeighMemoriesCommand::class,
            FadeMemoriesCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateMemoryTool::class,
            UpdateMemoryTool::class,
            DeleteMemoryTool::class,
            WeighMemoriesTool::class,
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'memory' => Memory::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new MemorySearch();
    }

    public function settings(): array
    {
        return [
            new SettingDeclaration(MemoryRootState::SESSION_START_MEMORY_LIMIT, 'Memories shown to an agent at a session start', SettingType::Number, 20),
            new SettingDeclaration(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED, 'Tool uses before an agent must make or weigh a memory', SettingType::Number, 10),
            new SettingDeclaration(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS, 'Context percents at which an agent weighs its memories', SettingType::Text, '50, 80, 90'),
        ];
    }

    public function states(): array
    {
        return [
            MemoryRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'memories.index',
                'Memories',
                Icon::Bulb,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
