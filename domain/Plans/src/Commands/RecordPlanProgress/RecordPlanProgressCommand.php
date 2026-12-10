<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPlanProgress;

use App\Bus\Attributes\HandledBy;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\PlanCommand;

/**
 * Records a plan's task counts. Only adding tasks to a phase, counting a task's move and starting a plan run it.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(RecordPlanProgressHandler::class)]
final readonly class RecordPlanProgressCommand extends PlanCommand
{
    public function __construct(public string $planId, public PlanProgress $progress) {}
}
