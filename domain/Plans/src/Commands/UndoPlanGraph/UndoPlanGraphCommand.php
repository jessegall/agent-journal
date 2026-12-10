<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UndoPlanGraph;

use App\Bus\Attributes\Commands\RequiresRequestKey;
use Domain\Plans\PlanCommand;

/**
 * The planner undoes their last apply of a plan's waits, while no one changed the waits since.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class UndoPlanGraphCommand extends PlanCommand
{
    public function __construct(public string $planId) {}
}
