<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RemovePlanTask;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Plan;

/**
 * Takes a task out of a plan.
 */
final readonly class RemovePlanTaskCommand extends PlanCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Plan::class)]
        public string $planId,
        public string $taskId,
    ) {}
}
