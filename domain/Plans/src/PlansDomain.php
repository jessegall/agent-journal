<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordTransferred;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\AddPlannedPhases\AddPlannedPhasesCommand;
use Domain\Plans\Commands\AddPlannedTasks\AddPlannedTasksCommand;
use Domain\Plans\Commands\ApplyApproval\ApplyApprovalCommand;
use Domain\Plans\Commands\ApproveAhead\ApproveAheadCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\HoldPlan\HoldPlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Commands\WithdrawApproval\WithdrawApprovalCommand;
use Domain\Plans\Commands\WithdrawApprovalsOfRecord\WithdrawApprovalsOfRecordCommand;
use Domain\Plans\Commands\WritePlan\WritePlanCommand;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\Examples\PlansExample;
use Domain\Plans\Http\ChatPlanSource;
use Domain\Plans\Http\Pages\ChatPlanPage;
use Domain\Plans\Http\Pages\ChatPlansPage;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Domain\Plans\Http\Pages\PlanTasksPage;
use Domain\Plans\Http\PlanCard;
use Domain\Plans\Http\PlanPanelItemSource;
use Domain\Plans\Listeners\CompleteFinishedPlan;
use Domain\Plans\Listeners\HandTasksOfPlanOver;
use Domain\Plans\Listeners\StartPlanOfStartedTask;
use Domain\Plans\Listeners\WithdrawApprovalsOfDeletedRecord;
use Domain\Plans\Marks\CreatedPlanMark;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\Mcp\Tools\IndexPlansTool;
use Domain\Plans\Mcp\Tools\PlanOverviewTool;
use Domain\Plans\Mcp\Tools\RemovePlanTaskTool;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\Models\Plan;
use Domain\Plans\Overview\PlanOverviewSection;
use Domain\Plans\Overview\WorkedPlanSection;
use Domain\Plans\Scripting\PlanCompletedTrigger;
use Domain\Plans\States\PlansRootState;
use Domain\Plans\Support\PlanTaskGuard;
use Domain\Plans\Support\PlanTaskPrecedence;
use Domain\Plans\Support\PlanTaskPriority;
use Domain\Plans\Support\PlanTaskWaitSource;
use Domain\Plans\Support\PlanWorkers;
use Domain\Plans\Support\WaitingPlanSource;
use Domain\Plans\Triggers\PlanFinished;
use Domain\Scripts\ScriptsDomain;
use Domain\Tags\TagsDomain;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * The Plans domain: goals with phases holding tasks in order.
 */
#[Registers(
    models: ['plan' => Plan::class],
    commands: [
        CreatePlanCommand::class,
        UpdatePlanCommand::class,
        DeletePlanCommand::class,
        CreatePhaseCommand::class,
        DeletePhaseCommand::class,
        AddPhaseTaskCommand::class,
        RemovePlanTaskCommand::class,
        WritePlanCommand::class,
        AddPlannedPhasesCommand::class,
        AddPlannedTasksCommand::class,
        ApproveAheadCommand::class,
        ApplyApprovalCommand::class,
        HoldPlanCommand::class,
        WithdrawApprovalCommand::class,
        WithdrawApprovalsOfRecordCommand::class,
    ],
    tools: [
        IndexPlansTool::class,
        PlanOverviewTool::class,
        CreatePlanTool::class,
        UpdatePlanTool::class,
        DeletePlanTool::class,
        CreatePhaseTool::class,
        DeletePhaseTool::class,
        AddPhaseTaskTool::class,
        RemovePlanTaskTool::class,
    ],
    states: [PlansRootState::class],
    pages: [
        PlansIndexPage::class,
        PlanShowPage::class,
        PlanTasksPage::class,
        ChatPlansPage::class,
        ChatPlanPage::class,
    ],
    extensions: [
        PlansExample::class,
        PlanFinished::class,
        WaitingPlanSource::class,
        PlanTaskGuard::class,
        PlanTaskWaitSource::class,
        PlanTaskPrecedence::class,
        PlanTaskPriority::class,
        PlanCompletedTrigger::class,
        PlanCard::class,
        CreatedPlanMark::class,
        ChatPlanSource::class,
        PlanPanelItemSource::class,
        PlanWorkers::class,
        WorkedPlanSection::class,
        PlanOverviewSection::class,
    ],
)]
final readonly class PlansDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('plans.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('plans.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, TasksDomain::class, AgentsDomain::class],
            optional: [ChatDomain::class, CommentsDomain::class, ScriptsDomain::class, TagsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [
            TaskUpdated::class => [StartPlanOfStartedTask::class],
            TaskEnded::class => [CompleteFinishedPlan::class],
            TaskDeleted::class => [CompleteFinishedPlan::class],
            PlanTaskRemoved::class => [CompleteFinishedPlan::class],
            RecordTransferred::class => [HandTasksOfPlanOver::class],
            RecordDeletedEvent::class => [WithdrawApprovalsOfDeletedRecord::class],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'plans.index',
                __('plans.navigation.label'),
                Icon::Flag,
                section: NavigationSection::Work,
                position: 20,
                words: [__('plans.navigation.words')],
            ),
        );
    }
}
