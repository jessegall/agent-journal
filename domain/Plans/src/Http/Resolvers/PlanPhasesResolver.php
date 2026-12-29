<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Support\RecordNumberWriter;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TasksApi;
use Override;

/**
 * Builds the phases of the plan the address names, with their tasks.
 *
 * @implements PageResolver<PlanPhasesData>
 */
final readonly class PlanPhasesResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private PlanRequest $request,
        private TasksApi $tasks,
        private RecordNumberWriter $numbers,
    ) {}

    /**
     * The plan's phases in order, with their tasks and how far each came.
     */
    #[Override]
    public function resolve(): PlanPhasesData
    {
        $plan = $this->request->record();
        $phases = $plan->phases()->inOrder()->get()->load('phaseTasks')->values()->all();
        $taskIds = $this->taskIdsOf($phases);
        $held = $this->tasks->findManyById($taskIds);

        return PlanPhasesData::fromPhases($phases, $held->all(), $plan->status)->withNamedRecords($this->numbers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Plan::class, $this->request->recordId());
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
