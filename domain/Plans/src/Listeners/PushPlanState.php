<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;

/**
 * Puts the started plan on the starting agent's stack in the same transaction as the start, so both commit or neither
 * does; a user's start has no stack and changes none.
 */
#[InCommandTransaction]
final readonly class PushPlanState implements Listener
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(PlanStarted $event): void
    {
        $this->stacks->activateForCaller($this->states->make(new PlanWorkStart($event->planId)));
    }
}
