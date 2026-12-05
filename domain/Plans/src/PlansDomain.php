<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Assignments\CandidatesDefinition;
use App\Assignments\Contracts\AssignableContributor;
use App\Assignments\Contracts\AutoAssignmentProvider;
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
use App\Support\Exports;
use App\Support\SearchSource;
use Domain\Plans\Commands\AssignPlanWork\AssignPlanWorkCommand;
use Domain\Plans\Commands\ReassignPlanWork\ReassignPlanWorkCommand;
use Domain\Plans\Commands\StartPlan\StartPlanCommand;
use Domain\Plans\Commands\UnassignPlanWork\UnassignPlanWorkCommand;
use Domain\Plans\Contracts\PlanRepository;
use Domain\Plans\Dtos\AssignedPlanFilters;
use Domain\Plans\Dtos\AssignedPlanList;
use Domain\Plans\Dtos\PhaseDetails;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Dtos\PlanDetails;
use Domain\Plans\Dtos\PlanFilters;
use Domain\Plans\Dtos\PlanList;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Dtos\PlanSelection;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Events\PlanReviewCancelled;
use Domain\Plans\Events\PlanReviewDecided;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Exceptions\StartRefused;
use Domain\Plans\Mcp\Resources\PlanResource;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Policies\PlanPolicy;
use Domain\Plans\Support\Assignments\PlanTaskCandidatesFactory;
use Domain\Plans\Support\Mcp\HeldPlansOverview;
use Domain\Plans\Support\PhaseAssignmentProvider;
use Domain\Plans\Support\PhaseRecords;
use Domain\Plans\Support\Plan\PlanReferenceRecognizer;
use Domain\Plans\Support\Plan\PlanSearchAccess;
use Domain\Plans\Support\Plan\PlanSearchProvider;
use Domain\Plans\Support\PlanAssignmentProvider;
use Domain\Plans\Support\PlanDraftBuilder;
use Domain\Plans\Support\PlanRecords;
use Domain\Plans\Support\PlanShareProvider;
use Domain\Plans\Support\Skills\PlanSkill;
use Domain\Plans\Support\States\PlanRootState;
use Domain\Plans\Support\States\ReviewPlanState;
use Domain\Plans\Support\States\WorkOnPlansState;
use Domain\Tasks\Support\TaskType;
use Domain\Tasks\TasksDomain;

final class PlansDomain extends Domain implements
    AssignableContributor,
    AutoAssignmentProvider,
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
        return 'A goal with phases and the tasks in each phase.';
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

    public function exports(): Exports
    {
        return Exports::make()
            ->events(
                PlanStarted::class,
                PlanFinished::class,
                PlanCancelled::class,
                PlanProgressChanged::class,
                PlanReviewRequested::class,
                PlanReviewCancelled::class,
                PlanReviewDecided::class,
            )
            ->contracts(
                PlanRepository::class
            )
            ->values(
                PlanFilters::class,
                PlanList::class,
                PlanSelection::class,
                PlanCard::class,
                AssignedPlanFilters::class,
                AssignedPlanList::class,
                PlanProgress::class,
                PlanReviewStatus::class,
                PlanType::class,
                PlanStatus::class,
                PlanDetails::class,
                PhaseDetails::class,
            )
            ->commands(
                StartPlanCommand::class,
                AssignPlanWorkCommand::class,
                ReassignPlanWorkCommand::class,
                UnassignPlanWorkCommand::class,
            )
            ->exceptions(PlanMissing::class, PhaseMissing::class, StartRefused::class)
            ->build();
    }

    public function assignableRecords(): array
    {
        return [
            Plan::linkType() => PlanAssignmentProvider::class,
            Phase::linkType() => PhaseAssignmentProvider::class,
        ];
    }

    public function autoAssigners(): array
    {
        return [];
    }

    public function assignmentCandidates(): array
    {
        return [
            new CandidatesDefinition(
                PlanTaskCandidatesFactory::KEY,
                TaskType::linkType(),
                PlanTaskCandidatesFactory::class,
                'Tasks in a started plan',
            ),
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
            Plan::linkType() => PlanRecords::class,
            Phase::linkType() => PhaseRecords::class,
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                PlanPolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Admin],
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
