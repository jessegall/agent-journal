<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Commands\UpdatePlanTask\UpdatePlanTaskCommand;
use Domain\Plans\Http\Pages\ChatPlanPage;
use Domain\Plans\Http\Pages\ChatPlansPage;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Domain\Plans\Http\Pages\PlanTasksPage;
use Domain\Plans\Http\PlanCard;
use Domain\Plans\Listeners\RecordPlannedTaskEnd;
use Domain\Plans\Listeners\RemoveTaskFromPlan;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\Mcp\Tools\IndexPlansTool;
use Domain\Plans\Mcp\Tools\RemovePlanTaskTool;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\Models\Plan;
use Domain\Plans\Scripting\PlanCompletedTrigger;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * The Plans domain: goals with phases holding tasks in order.
 */
final readonly class PlansDomain implements ActionMarkProvider, Domain, RecordCardProvider, ScreenProvider, ScriptTriggerProvider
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
            required: [
                TasksDomain::class,
                AgentsDomain::class,
            ],
            optional: [
                ChatDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return PlansApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreatePlanCommand::class,
            UpdatePlanCommand::class,
            DeletePlanCommand::class,
            CreatePhaseCommand::class,
            DeletePhaseCommand::class,
            AddPhaseTaskCommand::class,
            RemovePlanTaskCommand::class,
            UpdatePlanTaskCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $preview = new MarkPreview(__('plans.mark.request'), Icon::Flag);

        return [
            new ActionDefinition('plans', MarkStep::Request, $preview, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexPlansTool::class,
            CreatePlanTool::class,
            UpdatePlanTool::class,
            DeletePlanTool::class,
            CreatePhaseTool::class,
            DeletePhaseTool::class,
            AddPhaseTaskTool::class,
            RemovePlanTaskTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [
            TaskDeleted::class => [
                RemoveTaskFromPlan::class,
            ],
            TaskUpdated::class => [
                RecordPlannedTaskEnd::class,
            ],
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
    public function screens(): array
    {
        return [
            PlansIndexPage::class,
            PlanShowPage::class,
            PlanTasksPage::class,
            ChatPlansPage::class,
            ChatPlanPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'plan' => Plan::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new PlanSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('plans.index', __('plans.navigation.label'), Icon::Flag, section: NavigationSection::Work, position: 20));
    }

    #[Override]
    public function recordCards(): array
    {
        return [
            PlanCard::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            PlanCompletedTrigger::class,
        ];
    }
}
