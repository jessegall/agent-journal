<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Support\RecordFactsReader;
use App\Http\Support\RecordNumberWriter;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Collection;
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
        private RecordFactsReader $facts,
    ) {}

    /**
     * The plan's phases in order, with their tasks and how far each came.
     */
    #[Override]
    public function resolve(): PlanPhasesData
    {
        $plan = $this->request->record();
        $phases = $this->phasesOf($plan);
        $taskIds = $this->taskIdsOf($phases);
        $held = $this->tasks->findManyById($taskIds);

        $facts = $this->facts->factsOf(Task::class, $taskIds);
        $view = PlanPhasesData::fromPhases($phases, $held->all(), $plan->status, $facts);

        return $view->withNamedRecords($this->numbers);
    }

    /**
     * The broadcasts after which the facts of the phases' tasks may differ, beside those of the tasks.
     *
     * @return list<string>
     */
    public function factEvents(): array
    {
        return array_map(DataResolver::broadcastNameOf(...), $this->facts->reloadSignals(Task::class));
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
     * The phases of the plan in order, each with its tasks, read in parts.
     *
     * @param  Plan  $plan
     * @return list<Phase>
     */
    private function phasesOf(Plan $plan): array
    {
        $places = $plan->phaseTasks()->inPartsById()->collect()->groupBy('phase_id');
        $phases = array_values($plan->phases()->inPartsById()->sortBy('position')->all());

        foreach ($phases as $phase) {
            $phase->setRelation('phaseTasks', new Collection($places->get($phase->id, [])));
        }

        return $phases;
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
