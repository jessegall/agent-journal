<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\StateProvider;
use App\Skills\Contracts\SkillProvider;
use App\States\AgentState;
use App\Support\Exports;
use App\Support\SearchSource;
use Domain\Memory\Contracts\MemoryRepository;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\MemoryPage;
use Domain\Memory\Events\MemoryEvent;
use Domain\Memory\Events\MemoryRevised;
use Domain\Memory\Events\MemorySaved;
use Domain\Memory\Events\MemoryWeighed;
use Domain\Memory\Exceptions\MemoryRevisionChanged;
use Domain\Memory\Mcp\Resources\MemoryResource;
use Domain\Memory\Policies\MemoryPolicy;
use Domain\Memory\Support\MemorySearchAccess;
use Domain\Memory\Support\MemorySearchProvider;
use Domain\Memory\Support\Skills\MemorySkill;
use Domain\Memory\Support\States\MemoryReviewState;
use Domain\Memory\Support\States\MemoryState;

final class MemoryDomain extends Domain implements
    BaseStateProvider,
    McpToolProvider,
    PolicyProvider,
    SkillProvider,
    StateProvider
{
    use HasStates;

    /**
     * @return list<class-string<AgentState>>
     */
    public function baseStates(): array
    {
        return [
            MemoryState::class,
            MemoryReviewState::class,
        ];
    }

    /**
     * @return list<class-string<AgentState>>
     */
    public function states(): array
    {
        return [
            MemoryState::class,
            MemoryReviewState::class,
        ];
    }

    public function description(): string
    {
        return 'The weighted memories each agent keeps past its context window.';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->events(MemorySaved::class, MemoryRevised::class, MemoryWeighed::class)
            ->contracts(MemoryRepository::class, MemoryEvent::class)
            ->values(MemoryPage::class, MemoryCard::class)
            ->exceptions(MemoryRevisionChanged::class)
            ->build();
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                MemoryPolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit],
            ),
        ];
    }

    public function searchSources(): array
    {
        return [SearchSource::make('memory', 'Memories', Icon::Memory, MemorySearchAccess::class, MemorySearchProvider::class)];
    }

    public function skills(): array
    {
        return [MemorySkill::class];
    }

    public function mcpResources(): array
    {
        return [MemoryResource::class];
    }

    public function overviewContributions(): array
    {
        return [];
    }
}
