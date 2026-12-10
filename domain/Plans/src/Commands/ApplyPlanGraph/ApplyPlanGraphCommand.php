<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApplyPlanGraph;

use App\Bus\Attributes\Commands\RequiresRequestKey;
use Domain\Plans\PlanCommand;

/**
 * The planner applies the waits suggested for a plan's tasks, as one version-checked change, and can undo it after.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class ApplyPlanGraphCommand extends PlanCommand
{
    public function __construct(public string $planId) {}
}
