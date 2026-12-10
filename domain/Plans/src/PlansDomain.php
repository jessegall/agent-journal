<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Assignments\Contracts\AssignableContributor;
use App\Domains\Concerns\HasAssignableRecords;
use App\Domains\Concerns\HasLinkRecords;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\DraftBuilderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\ShareRecordContributor;
use App\Records\Contracts\StateProvider;
use App\Records\Dtos\ShareRecordDefinition;
use App\Skills\Contracts\SkillProvider;
use App\Support\SearchSource;
use Domain\Plans\Mcp\Resources\PlanResource;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Policies\PlanPolicy;
use Domain\Plans\Support\Mcp\HeldPlansOverview;
use Domain\Plans\Support\PhaseAssignmentProvider;
use Domain\Plans\Support\PhaseLinkSource;
use Domain\Plans\Support\Plan\PlanReferenceRecognizer;
use Domain\Plans\Support\Plan\PlanSearchAccess;
use Domain\Plans\Support\Plan\PlanSearchProvider;
use Domain\Plans\Support\PlanAssignmentProvider;
use Domain\Plans\Support\PlanDraftBuilder;
use Domain\Plans\Support\PlanRecordProvider;
use Domain\Plans\Support\PlanShareProvider;
use Domain\Plans\Support\Skills\PlanSkill;
use Domain\Plans\Support\States\PlanRootState;
use Domain\Plans\Support\States\ReviewPlanState;
use Domain\Plans\Support\States\WorkOnPlansState;
use Domain\Tasks\TasksDomain;

final class PlansDomain extends Domain implements
    AssignableContributor,
    BaseStateProvider,
    DraftBuilderProvider,
    LinkRecordProvider,
    McpToolProvider,
    NavigationProvider,
    PolicyProvider,
    ShareRecordContributor,
    SkillProvider,
    StateProvider
{
    use HasAssignableRecords;
    use HasLinkRecords;
    use HasStates;

    public function description(): string
    {
        return 'Plans, phases and tasks';
    }

    public function draftBuilders(): array
    {
        return ['plan' => PlanDraftBuilder::class];
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [
            TasksDomain::class,
        ];
    }

    public function assignableRecords(): array
    {
        return [
            Plan::linkType() => PlanAssignmentProvider::class,
            Phase::linkType() => PhaseAssignmentProvider::class,
        ];
    }

    /**
     * A plan may be shared as a summary root; it is never selected as a linked record of another share.
     */
    public function shareRecords(): array
    {
        return [new ShareRecordDefinition(Plan::linkType(), Plan::class, PlanShareProvider::class, [])];
    }

    public function linkRecords(): array
    {
        return [
            Plan::linkType() => PlanRecordProvider::class,
            Phase::linkType() => PhaseLinkSource::class,
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                PlanPolicy::class,
                [AccessType::View, AccessType::Create, AccessType::Update, AccessType::Admin],
            ),
        ];
    }

    public function skills(): array
    {
        return [PlanSkill::class];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('list', 'Plans', 'plans.list', Icon::Plan, position: 20),
        ];
    }

    public function baseStates(): array
    {
        return [PlanRootState::class];
    }

    public function states(): array
    {
        return [
            PlanRootState::class,
            WorkOnPlansState::class,
            ReviewPlanState::class,
        ];
    }

    public function mcpResources(): array
    {
        return [PlanResource::class];
    }

    public function overviewContributions(): array
    {
        return [HeldPlansOverview::class];
    }

    public function searchSources(): array
    {
        return [
            SearchSource::make(
                'plan',
                'Plans',
                Icon::Plan,
                PlanSearchAccess::class,
                PlanSearchProvider::class,
                PlanReferenceRecognizer::class,
            ),
        ];
    }
}
