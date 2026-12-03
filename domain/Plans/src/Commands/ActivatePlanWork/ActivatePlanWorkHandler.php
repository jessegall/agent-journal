<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ActivatePlanWork;

use App\States\CallerStackTargets;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Events\PlanWorkAccepted;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * The plan's working frame goes on the stack of the agent that started it; a user's start has no stack and changes
 * none.
 */
final readonly class ActivatePlanWorkHandler extends PlanCommandHandler
{
    public function __construct(private CallerStackTargets $targets, private Dispatcher $events) {}

    public function handle(ActivatePlanWorkCommand $command): void
    {
        foreach ($this->targets->ofCaller() as $target) {
            $this->events->dispatch(new PlanWorkAccepted($target, $command->planId));
        }
    }
}
