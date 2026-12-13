<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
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
use Override;

/**
 * The Memory domain: text an agent needs after its context is compacted, kept while its weight lasts.
 */
final readonly class MemoryDomain implements Domain
{
    // ----------[ Registration ]----------

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return MemoryApi::class;
    }

    #[Override]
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

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateMemoryTool::class,
            UpdateMemoryTool::class,
            DeleteMemoryTool::class,
            WeighMemoriesTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'memory' => Memory::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new MemorySearch();
    }

    #[Override]
    public function settings(): array
    {
        return [
            new SettingDeclaration(MemoryRootState::SESSION_START_MEMORY_LIMIT, 'Memories shown to an agent at a session start', SettingType::Number, 20),
            new SettingDeclaration(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED, 'Tool uses before an agent must make or weigh a memory', SettingType::Number, 10),
            new SettingDeclaration(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS, 'Context percents at which an agent weighs its memories', SettingType::Text, '50, 80, 90'),
        ];
    }

    #[Override]
    public function states(): array
    {
        return [
            MemoryRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('memories.index', 'Memories', Icon::Bulb));
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }
}
