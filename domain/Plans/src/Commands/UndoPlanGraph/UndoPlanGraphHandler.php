<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UndoPlanGraph;

use App\Bus\Attributes\AtomicChildren;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanGraphChangeMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanGraphCache;
use Domain\Tasks\Commands\ApplyTaskWaits\ApplyTaskWaitsCommand;
use Generator;

/**
 * Applies the kept inverse change at the version the apply left, then forgets it; a change made meanwhile refuses
 * the undo and keeps the newer waits.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(Plan::class, [
    new IdScope(new EntryValue('command.planId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The change of the waits is the undo.')]
final readonly class UndoPlanGraphHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private PlanGraphCache $changes,
        #[Resolver]
        private PhaseTaskResolver $phaseTaskResolver,

    ) {}

    /**
     * @return Generator<int, ApplyTaskWaitsCommand, int, null>
     *
     * @throws PlanGraphChangeMissing
     */
    public function handle(UndoPlanGraphCommand $command): Generator
    {
        $plan = $this->plan->resolve();
        $actorId = $command->dispatchedBy()->id;
        $undo = $this->changes->undo($plan->id, $actorId)->getOrThrow(PlanGraphChangeMissing::undo());

        $taskIds = $this->phaseTaskResolver->taskIdsForPlan($plan->id)->resolve();

        yield new ApplyTaskWaitsCommand($taskIds, $undo->version, $undo->added, $undo->removed);

        $this->changes->forgetUndo($plan->id, $actorId);

        return null;
    }
}
