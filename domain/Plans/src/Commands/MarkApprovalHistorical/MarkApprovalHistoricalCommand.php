<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\MarkApprovalHistorical;

use App\Bus\Attributes\HandledBy;
use Domain\Plans\PlanCommand;

/**
 * Marks a plan's current approval historical once the plan changed after it; a plan with none is left as it is. Only
 * editing a plan, adding a phase and adding tasks to a phase run it.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(MarkApprovalHistoricalHandler::class)]
final readonly class MarkApprovalHistoricalCommand extends PlanCommand
{
    public function __construct(public string $planId) {}
}
