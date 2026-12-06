<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanProgressCount;
use Domain\Tasks\Contracts\TaskStateEvent;

/**
 * Moves the task tallies of the phase holding a task, and of its plan, from the state the task left to the one it
 * entered, inside the transaction that changed the task. It takes the plan's structure lock first, as placing tasks
 * does, so two changes in one plan count one after the other; a task in no phase counts nowhere.
 */
#[InCommandTransaction]
final readonly class CountPhaseTaskState implements Listener
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PlanResolver $plan,

        #[Resolver]
        private PhaseResolver $phase,

    ) {}

    public function handle(TaskStateEvent $event): void
    {
        $enteredState = $event->enteredState();

        if ($event->previousStatus === $enteredState) {
            return;
        }

        $holder = $this->phase->holdingTask($event->taskId)->optional()->resolve();

        if ($holder->isEmpty()) {
            return;
        }

        $plan = $this->plan->one($holder->get()->plan_id)->resolve();
        $phase = $this->phase->holdingTask($event->taskId)->one()->resolve();

        $phase->recordProgress(PlanProgressCount::afterMove($phase->progress, $event->previousStatus, $enteredState));
        $plan->recordProgress(PlanProgressCount::afterMove($plan->progress, $event->previousStatus, $enteredState));
    }
}
