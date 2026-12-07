<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\FinishPlan;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Exceptions\PlanUnfinishedTaskRefusal;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanProgressCount;
use Domain\Tasks\Contracts\TaskProgressCounter;

final readonly class FinishPlanHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('phaseTasks')]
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
        $plan = $this->plan->resolve();

        $plan->assertEditableAtRevision($command->expectedRevision);
        $plan->assertStartedForFinish();
        $plan->assertTasksFinished(PlanProgressCount::of($this->progress->progressOf($plan->taskIds())));
        $plan->finish($command->note, $command->actor());
    }
}
