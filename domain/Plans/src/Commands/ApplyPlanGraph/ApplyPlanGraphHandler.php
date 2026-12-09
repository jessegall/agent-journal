<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApplyPlanGraph;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Data\PlanGraphUndo;
use Domain\Plans\Exceptions\PlanGraphChangeMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanGraphChange;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Tasks\Commands\ApplyTaskDependencies\ApplyTaskDependenciesCommand;
use Domain\Tasks\Commands\Support\ResolvesTaskGraph;
use Generator;

/**
 * Applies the planner's kept suggestion as one change of the plan's waits at the version it was made for, then keeps
 * the inverse change so the planner can undo it.
 */
#[Atomic]
final readonly class ApplyPlanGraphHandler extends PlanCommandHandler
{
    use InteractsWithBus;
    use ResolvesTaskGraph;

    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('phaseTasks', 'graphChanges')]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private PlanGraphEditor $editor,

    ) {}

    /**
     * @return Generator<int, ApplyTaskDependenciesCommand, int, void>
     *
     * @throws PlanGraphChangeMissing
     */
    public function handle(ApplyPlanGraphCommand $command): Generator
    {
        $plan = $this->plan->resolve();

        $change = $plan->graphChangeOf($command->actor())->getOrThrow(PlanGraphChangeMissing::suggestion());
        $apply = $this->dependencyChange($plan, $change);

        $graph = yield from $this->childResult($apply);

        $undo = PlanGraphUndo::from([
            'version' => $graph->version,
            'added' => $apply->removed,
            'removed' => $apply->added,
        ]);

        $change->keepUndo($undo);
    }

    /**
     * @throws PlanGraphChangeMissing
     */
    private function dependencyChange(Plan $plan, PlanGraphChange $change): ApplyTaskDependenciesCommand
    {
        $suggestion = $change->usable_suggestion->getOrThrow(PlanGraphChangeMissing::suggestion());

        $ids = $plan->taskIds();
        $tasks = $this->graphTasksOf($ids);
        $now = $this->graphEdgesOf($tasks, $ids);
        $added = $this->editor->pairsOnlyIn($suggestion->edges, $now);
        $removed = $this->editor->pairsOnlyIn($now, $suggestion->edges);

        return new ApplyTaskDependenciesCommand($ids, $suggestion->baseVersion, $added, $removed);
    }
}
