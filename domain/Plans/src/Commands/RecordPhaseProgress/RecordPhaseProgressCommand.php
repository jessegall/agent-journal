<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPhaseProgress;

use App\Bus\Attributes\HandledBy;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\PlanCommand;

/**
 * Records a phase's task counts. Only adding tasks to a phase and counting a task's move run it.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(RecordPhaseProgressHandler::class)]
final readonly class RecordPhaseProgressCommand extends PlanCommand
{
    public function __construct(public string $phaseId, public PlanProgress $progress) {}
}
