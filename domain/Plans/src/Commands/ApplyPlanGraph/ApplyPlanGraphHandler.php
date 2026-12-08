<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApplyPlanGraph;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Dtos\PlanGraphUndo;
use Domain\Plans\Exceptions\PlanGraphChangeMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanGraphCache;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Tasks\Commands\ApplyTaskDependencies\ApplyTaskDependenciesCommand;
use Domain\Tasks\Contracts\TaskGraphSource;
use Generator;

/**
 * Applies the planner's kept suggestion as one change of the plan's waits at the version it was made for, then keeps
 * the inverse change so the planner can undo it.
 */
#[Atomic]
final readonly class ApplyPlanGraphHandler extends PlanCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('phaseTasks')]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private PlanGraphCache $changes,
        private TaskGraphSource $graphs,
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

        $actorId = $command->actor()->id;

        $planId = $plan->id;
        $apply = $this->dependencyChange($plan, $actorId);

        $graph = yield from $this->childResult($apply);

        $this->changes->keepUndo($planId, $actorId, new PlanGraphUndo($graph->version, $apply->removed, $apply->added));
    }

    private function dependencyChange(Plan $plan, string $actorId): ApplyTaskDependenciesCommand
    {
        $planId = $plan->id;
        $suggestion = $this->changes->suggestion($planId, $actorId)->getOrThrow(PlanGraphChangeMissing::suggestion());

        $ids = $plan->taskIds();
        $now = $this->graphs->graphOf($planId, $ids, '', '')->edges;
        $added = $this->editor->pairsOnlyIn($suggestion->edges, $now);
        $removed = $this->editor->pairsOnlyIn($now, $suggestion->edges);

        return new ApplyTaskDependenciesCommand($ids, $suggestion->baseVersion, $added, $removed);
    }
}
