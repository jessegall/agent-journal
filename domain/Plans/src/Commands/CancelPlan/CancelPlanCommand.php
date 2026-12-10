<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlan;

use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\PlanCommand;

/**
 * Cancels a plan with its reason at the revision the caller read, and in the state it read when it names one; its
 * tasks and assignments keep their state.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
final readonly class CancelPlanCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $expectedRevision,
        public string $reason,
        public PlanStatus|null $expectedState = null,
    ) {}
}
