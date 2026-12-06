<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\FinishPlan;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Exceptions\PlanUnfinishedTaskRefusal;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Contracts\TaskProgressCounter;

final readonly class FinishPlanHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PhaseTaskResolver $task,

        #[Locked]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private TaskProgressCounter $progress,

    ) {}

    /**
     * @throws PlanRevisionChanged
     * @throws PlanUnfinishedTaskRefusal
     */
    public function handle(FinishPlanCommand $command): void
    {
        $plan = $this->lockPlanAtRevision($this->plan, $command->planId, $command->expectedRevision);

        if (! $plan->isStarted()) {
            throw PlanUnfinishedTaskRefusal::notStarted($plan->number, $plan->status->value);
        }

        $taskIds = $this->task->taskIdsForPlan($plan->id)->resolve();
        $unfinished = $this->progress->progressOf($taskIds)->unfinished();

        if ($unfinished > 0) {
            throw PlanUnfinishedTaskRefusal::for($plan->number, $unfinished);
        }

        $plan->finish($command->note, $command->dispatchedBy());
    }
}
