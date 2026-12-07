<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Support\Plan\PlanProgressCount;
use Domain\Tasks\Contracts\TaskStateEvent;
use Domain\Tasks\Enums\TaskStatus;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Phase::class, new PredicateScope('holdingTask', new Bind('taskId')))]

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Moves the task tallies of the phase holding a task, and of its plan, from the state the task left to the one it
 * entered, inside the transaction that changed the task. It takes the plan's structure lock first, as placing tasks
 * does, so two changes in one plan count one after the other; a task in no phase counts nowhere.
 */
final readonly class CountPhaseTaskState implements Listener
{
    /**
     * @param  PhaseResolver<Option<Phase>>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('plan')]
        private PhaseResolver $phase,

    ) {}

    public function handle(TaskStateEvent $event): void
    {
        $enteredState = $event->enteredState();

        if ($this->keepsTaskState($event, $enteredState)) {
            return;
        }

        $holder = $this->phase->resolve();

        if ($holder->isEmpty()) {
            return;
        }

        $phase = $holder->get();
        $this->recordProgress($phase, $event, $enteredState);
    }

    private function recordProgress(Phase $phase, TaskStateEvent $event, TaskStatus $enteredState): void
    {
        $plan = $phase->plan;

        $phase->recordProgress(PlanProgressCount::afterMove($phase->progress, $event->previousStatus, $enteredState));
        $plan->recordProgress(PlanProgressCount::afterMove($plan->progress, $event->previousStatus, $enteredState));
    }

    private function keepsTaskState(
        \Domain\Tasks\Contracts\TaskStateEvent $event,
        \Domain\Tasks\Enums\TaskStatus $enteredState,
    ): bool
    {
        return $event->previousStatus === $enteredState;
    }
}
