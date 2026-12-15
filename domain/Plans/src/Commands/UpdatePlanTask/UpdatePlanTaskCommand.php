<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UpdatePlanTask;

use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Data\UpdatePlanTaskData;
use Domain\Plans\Models\Plan;

/**
 * Records in a plan whether one of its tasks has ended.
 */
final readonly class UpdatePlanTaskCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        public string $taskId,
        public UpdatePlanTaskData $data,
    ) {}
}
