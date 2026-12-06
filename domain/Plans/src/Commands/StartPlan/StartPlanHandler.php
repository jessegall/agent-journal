<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\StartPlan;

use App\Bus\Attributes\Atomic;
use App\States\Contracts\Work\CallerStackTargetReader;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Events\PlanWorkAccepted;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Starts the plan once, under its row lock, by the same rule the plans read offers; a start that changed the plan
 * puts its working frame on the starting agent's stack in the same transaction.
 */
#[Atomic]
final readonly class StartPlanHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private CallerStackTargetReader $targets,
        private Dispatcher $events,

    ) {}

    public function handle(StartPlanCommand $command): void
    {
        $plan = $this->plan->resolve();

        if (! $plan->startOnce($command->actor())) {
            return;
        }

        foreach ($this->targets->ofCaller() as $target) {
            $this->events->dispatch(new PlanWorkAccepted($target, $plan->id));
        }
    }
}
