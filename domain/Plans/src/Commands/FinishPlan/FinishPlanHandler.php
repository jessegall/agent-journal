<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\FinishPlan;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanHasUnfinishedTasks;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Contracts\TaskProgressCounter;

final readonly class FinishPlanHandler extends PlanCommandHandler
{
    public function __construct(
        private TaskProgressCounter $progress,
        #[Resolver]
        private PhaseTaskResolver $phaseTaskResolver,
        #[Locked]
        private PlanResolver $planResolver,
    ) {}

    /**
     * @throws PlanRevisionChanged
     * @throws PlanHasUnfinishedTasks
     */
    public function handle(FinishPlanCommand $command): void
    {
        $plan = $this->lockPlanAtRevision($this->planResolver, $command->planId, $command->expectedRevision);

        if (! $plan->isStarted()) {
            throw PlanHasUnfinishedTasks::notStarted($plan->number, $plan->status->value);
        }

        $taskIds = $this->phaseTaskResolver->taskIdsForPlan($plan->id)->resolve();
        $unfinished = $this->progress->progressOf($taskIds)->unfinished();

        if ($unfinished > 0) {
            throw PlanHasUnfinishedTasks::for($plan->number, $unfinished);
        }

        $plan->finish($command->note, $command->dispatchedBy());
    }
}
