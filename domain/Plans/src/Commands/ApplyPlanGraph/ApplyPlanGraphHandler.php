<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApplyPlanGraph;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Dtos\PlanGraphUndo;
use Domain\Plans\Exceptions\PlanGraphChangeMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanGraphCache;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Tasks\Commands\ApplyTaskWaits\ApplyTaskWaitsCommand;
use Domain\Tasks\Contracts\TaskGraphQuery;
use Domain\Tasks\Data\TaskGraphSuggestion;
use Generator;

/**
 * Applies the planner's kept suggestion as one change of the plan's waits at the version it was made for, then keeps
 * the inverse change so the planner can undo it.
 */
#[AtomicChildren('The change of the waits is the apply.')]
final readonly class ApplyPlanGraphHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private PlanResolver $plan,

        #[Resolver]
        private PhaseTaskResolver $task,

        // ----------[ Dependencies ]----------

        private PlanGraphCache $changes,
        private TaskGraphQuery $graphs,
        private PlanGraphEditor $editor,

    ) {}

    /**
     * @return Generator<int, ApplyTaskWaitsCommand, int, null>
     *
     * @throws PlanGraphChangeMissing
     */
    public function handle(ApplyPlanGraphCommand $command): Generator
    {
        $plan = $this->plan->resolve();
        $actorId = $command->dispatchedBy()->id;
        $suggestion = $this->changes->suggestion($plan->id, $actorId)->getOrThrow(PlanGraphChangeMissing::suggestion());

        return yield from $this->applySuggestion($plan, $actorId, $suggestion);
    }

    private function applySuggestion(Plan $plan, string $actorId, TaskGraphSuggestion $suggestion): Generator
    {
        $ids = $this->task->taskIdsForPlan($plan->id)->resolve();
        $now = $this->graphs->graphOf($plan->id, $ids, '', '')->edges;
        $added = $this->editor->pairsOnlyIn($suggestion->edges, $now);
        $removed = $this->editor->pairsOnlyIn($now, $suggestion->edges);

        $version = yield from Child::result(new ApplyTaskWaitsCommand(
            $ids,
            $suggestion->baseVersion,
            $added,
            $removed,
        ));

        $this->changes->keepUndo($plan->id, $actorId, new PlanGraphUndo($version, $removed, $added));

        return null;
    }
}
