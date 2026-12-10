<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskHandler;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseHandler;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanHandler;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseHandler;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanHandler;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskHandler;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanHandler;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Listeners\RemoveDeletedTask;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\Mcp\Tools\CreatePhaseTool;
use Domain\Plans\Mcp\Tools\CreatePlanTool;
use Domain\Plans\Mcp\Tools\DeletePhaseTool;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\Mcp\Tools\RemovePlanTaskTool;
use Domain\Plans\Mcp\Tools\UpdatePlanTool;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PhaseTaskResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\TasksDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * The Plans domain: goals with phases holding tasks in order. The one way in for every other part.
 */
final readonly class PlansDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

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
            new NavigationItem('plans.index', 'Plans', Icon::Plan),
        );
    }

    // ----------[ Reads ]----------

    /**
     * The plan with the id, or none.
     *
     * @return Option<Plan>
     */
    public function find(string $id): Option
    {
        return Plan::findById($id);
    }

    /**
     * The plan with the id; fails when there is none.
     */
    public function findOrFail(string $id): Plan
    {
        return Plan::query()->withId($id)->firstOrFail();
    }

    /**
     * Every plan, newest number first, for a list page to page.
     *
     * @return Builder<Plan>
     */
    public function listQuery(): Builder
    {
        return Plan::query()->newestNumberFirst();
    }

    /**
     * The plan's phases, in order.
     *
     * @return Collection<int, Phase>
     */
    public function phasesOf(Plan $plan): Collection
    {
        return $plan->phases()->inOrder()->get();
    }

    /**
     * Every plan that holds the task.
     *
     * @return Collection<int, Plan>
     */
    public function plansWithTask(string $taskId): Collection
    {
        return Plan::query()->holdingTask($taskId)->get();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a plan.
     */
    public function create(Actor $actor, CreatePlanData $data): PlanResource
    {
        return $this->commands->dispatch(new CreatePlanCommand($actor->getKey(), $data));
    }

    /**
     * Updates the plan.
     */
    public function update(Actor $actor, string $planId, UpdatePlanData $data): PlanResource
    {
        return $this->commands->dispatch(new UpdatePlanCommand($actor->getKey(), $planId, $data));
    }

    /**
     * Deletes the plan.
     */
    public function delete(Actor $actor, string $planId): void
    {
        $this->commands->dispatch(new DeletePlanCommand($actor->getKey(), $planId));
    }

    /**
     * Creates a phase in the plan.
     */
    public function createPhase(Actor $actor, string $planId, CreatePhaseData $data): PhaseResource
    {
        return $this->commands->dispatch(new CreatePhaseCommand($actor->getKey(), $planId, $data));
    }

    /**
     * Deletes the phase.
     */
    public function deletePhase(Actor $actor, string $planId, string $phaseId): void
    {
        $this->commands->dispatch(new DeletePhaseCommand($actor->getKey(), $planId, $phaseId));
    }

    /**
     * Adds the task to the phase.
     */
    public function addPhaseTask(Actor $actor, string $planId, string $phaseId, string $taskId): PhaseTaskResource
    {
        return $this->commands->dispatch(new AddPhaseTaskCommand($actor->getKey(), $planId, $phaseId, $taskId));
    }

    /**
     * Removes the task from the plan.
     */
    public function removeTask(Actor $actor, string $planId, string $taskId): PlanResource
    {
        return $this->commands->dispatch(new RemovePlanTaskCommand($actor->getKey(), $planId, $taskId));
    }
}
