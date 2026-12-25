<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\RecordNumberWriter;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Models\Phase;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\TaskFilters;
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

    public function __construct(
        private PlanRequest $request,
        private TasksApi $tasks,
        private RecordNumberWriter $numbers,
    ) {}

    /**
     * The plan's phases in order, with their tasks, how far each came and the forms that add a task to each.
     */
    #[Override]
    public function resolve(): PlanPhasesData
    {
        $plan = $this->request->record();
        $phases = $plan->phases()->inOrder()->get()->load('phaseTasks')->values()->all();
        $taskIds = $this->taskIdsOf($phases);
        $held = $this->tasks->findManyById($taskIds);
        $filters = TaskFilters::all()->notEnded()->except($taskIds)->limit(self::OFFERED_TASK_MAXIMUM);
        $offered = $this->tasks->findMany($filters)->values()->all();

        return PlanPhasesData::fromPhases($phases, $offered, $held->all())->withNamedRecords($this->numbers);
    }

    /**
     * The ids of the tasks the phases hold.
     *
     * @param  list<Phase>  $phases
     * @return list<string>
     */
    private function taskIdsOf(array $phases): array
    {
        $taskIds = [];

        foreach ($phases as $phase) {
            foreach ($phase->phaseTasks as $phaseTask) {
                $taskIds[] = (string) $phaseTask->task_id;
            }
        }

        return $taskIds;
    }
}
