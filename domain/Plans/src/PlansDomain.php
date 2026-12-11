<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskHandler;
use Domain\Plans\Commands\CreatePhase\CreatePhaseHandler;
use Domain\Plans\Commands\CreatePlan\CreatePlanHandler;
use Domain\Plans\Commands\DeletePhase\DeletePhaseHandler;
use Domain\Plans\Commands\DeletePlan\DeletePlanHandler;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskHandler;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanHandler;
use Domain\Plans\Listeners\RemoveDeletedTask;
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
        return [TasksDomain::class];
    }

    public function handlers(): array
    {
        return [
            CreatePlanHandler::class,
            UpdatePlanHandler::class,
            DeletePlanHandler::class,
            CreatePhaseHandler::class,
            DeletePhaseHandler::class,
            AddPhaseTaskHandler::class,
            RemovePlanTaskHandler::class,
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
        return [TaskDeleted::class => [RemoveDeletedTask::class]];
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
        return ['plan' => Plan::class];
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
                Icon::Plan,
            ),
        );
    }
}
