<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\SuggestPlanGraph;

use Domain\Plans\PlanCommand;

/**
 * The planner asks which waits a plan's tasks need: the waits its phases already imply are left out, and the
 * suggestion is kept for the planner to apply.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
final readonly class SuggestPlanGraphCommand extends PlanCommand
{
    public function __construct(public string $planId) {}
}
