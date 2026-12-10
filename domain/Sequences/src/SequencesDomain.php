<?php

declare(strict_types=1);

namespace Domain\Sequences;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\DraftBuilderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\StateProvider;
use App\Skills\Contracts\SkillProvider;
use Domain\Scripts\ScriptsDomain;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\Policies\SequenceRunPolicy;
use Domain\Sequences\Support\SequenceDraftBuilder;
use Domain\Sequences\Support\Skills\SequencesSkill;
use Domain\Sequences\Support\States\FollowSequenceState;
use Domain\Sequences\Support\States\SequenceRootState;

final class SequencesDomain extends Domain implements
    BaseStateProvider,
    DraftBuilderProvider,
    McpToolProvider,
    NavigationProvider,
    PolicyProvider,
    SkillProvider,
    StateProvider
{
    use HasStates;

    public function description(): string
    {
        return 'Steps agents follow';
    }

    public function draftBuilders(): array
    {
        return ['sequence' => SequenceDraftBuilder::class];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                SequenceRunPolicy::class,
                [AccessType::Create, AccessType::Update],
            ),
            new PolicyDefinition(
                SequencePolicy::class,
                [AccessType::View, AccessType::Create, AccessType::Update],
            ),
        ];
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [ScriptsDomain::class];
    }

    public function navigation(): array
    {
        return [NavigationItem::link('index', 'Sequences', 'sequences.index', Icon::Sequence, position: 40)];
    }

    public function mcpResources(): array
    {
        return [];
    }

    public function overviewContributions(): array
    {
        return [];
    }

    public function baseStates(): array
    {
        return [SequenceRootState::class];
    }

    public function states(): array
    {
        return [
            SequenceRootState::class,
            FollowSequenceState::class,
        ];
    }

    public function skills(): array
    {
        return [SequencesSkill::class];
    }
}
