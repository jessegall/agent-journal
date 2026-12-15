<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Tasks\TasksApi;
use Override;

/**
 * Builds the phases of the plan the address names, with their tasks.
 *
 * @implements PageResolver<PlanPhasesData>
 */
final readonly class PlanPhasesResolver implements PageResolver
{
    /**
     * The most open tasks the form that adds a task to a phase offers.
     */
    private const int OFFERED_TASK_MAXIMUM = 50;

    public function __construct(private PlanRequest $request, private TasksApi $tasks) {}

    /**
     * The plan's phases in order, with their tasks, how far each came and the forms that add a task to each.
     */
    #[Override]
    public function resolve(): PlanPhasesData
    {
        $plan = $this->request->record();
        $phases = $plan->phases()->inOrder()->get()->load('phaseTasks')->all();
        $taskIds = $plan->allPhaseTasks()->pluck('task_id')->map(strval(...))->values()->all();
        $summaries = $this->tasks->summariesOf($taskIds);
        $openTasks = $this->tasks->firstOpen(self::OFFERED_TASK_MAXIMUM);

        return PlanPhasesData::fromPhases(array_values($phases), $openTasks, $summaries);
    }
}
