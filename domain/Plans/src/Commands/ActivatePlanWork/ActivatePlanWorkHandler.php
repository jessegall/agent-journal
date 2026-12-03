<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ActivatePlanWork;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Support\States\StartPayloads\PlanWorkStart;

/**
 * The plan's working frame goes on the stack of the agent that started it; a user's start has no stack and changes
 * none.
 */
final readonly class ActivatePlanWorkHandler extends PlanCommandHandler
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(ActivatePlanWorkCommand $command): void
    {
        $this->stacks->activateForCaller($this->states->make(new PlanWorkStart($command->planId)));
    }
}
