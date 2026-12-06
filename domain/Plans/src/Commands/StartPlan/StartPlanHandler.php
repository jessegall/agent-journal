<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\StartPlan;

use App\Bus\Attributes\AtomicChildren;
use App\States\Contracts\Work\CallerStackTargetReader;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Events\PlanWorkAccepted;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Starts the plan once, under its row lock, by the same rule the plans read offers; a start that changed the plan
 * puts its working frame on the starting agent's stack in the same transaction.
 */
#[AtomicChildren('The work frame belongs to the plan start.')]
final readonly class StartPlanHandler extends PlanCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private CallerStackTargetReader $targets,
        private Dispatcher $events,

    ) {}

    public function handle(StartPlanCommand $command): void
    {
        $plan = $this->plan->ofId($command->planId)->locked()->refusing(PlanMissing::withId($command->planId))->one()->resolve();

        if (! $plan->startOnce($command->dispatchedBy())) {
            return;
        }

        foreach ($this->targets->ofCaller() as $target) {
            $this->events->dispatch(new PlanWorkAccepted($target, $plan->id));
        }
    }
}
