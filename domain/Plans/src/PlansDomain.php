<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Listeners\RemoveTaskFromPlan;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\Mcp\Tools\RemovePlanTaskTool;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\TasksDomain;

/**
 * The Plans domain: goals with phases holding tasks in order.
 */
final readonly class PlansDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            TasksDomain::class,
        ];
    }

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
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreatePlanTool::class,
            UpdatePlanTool::class,
            DeletePlanTool::class,
            CreatePhaseTool::class,
            DeletePhaseTool::class,
            AddPhaseTaskTool::class,
            RemovePlanTaskTool::class,
        ];
    }

    public function listeners(): array
    {
        return [
            TaskDeleted::class => [
                RemoveTaskFromPlan::class,
            ],
        ];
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
            'plan' => Plan::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new PlanSearch();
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
            new NavigationItem(
                'plans.index',
                'Plans',
                Icon::Flag,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
