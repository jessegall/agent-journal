<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UndoPlanGraph;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanGraphChangeMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanGraphCache;
use Domain\Tasks\Commands\ApplyTaskDependencies\ApplyTaskDependenciesCommand;
use Generator;

/**
 * Applies the kept inverse change at the version the apply left, then forgets it; a change made meanwhile refuses
 * the undo and keeps the newer waits.
 */
#[Atomic]
final readonly class UndoPlanGraphHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('phaseTasks')]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private PlanGraphCache $changes,

    ) {}

    /**
     * @return Generator<int, ApplyTaskDependenciesCommand, mixed, void>
     *
     * @throws PlanGraphChangeMissing
     */
    public function handle(UndoPlanGraphCommand $command): Generator
    {
        $plan = $this->plan->resolve();

        $actorId = $command->actor()->id;

        $planId = $plan->id;
        $undo = $this->changes->undo($planId, $actorId)->getOrThrow(PlanGraphChangeMissing::undo());
        $taskIds = $plan->taskIds();

        yield new ApplyTaskDependenciesCommand(
            $taskIds,
            $undo->version,
            $undo->added,
            $undo->removed,
        );

        $this->changes->forgetUndo($planId, $actorId);
    }
}
