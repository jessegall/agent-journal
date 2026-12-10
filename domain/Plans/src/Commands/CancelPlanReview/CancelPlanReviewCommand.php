<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlanReview;

use Domain\Plans\PlanCommand;

/**
 * Withdraws a plan's review before a decision: the edition records the withdrawal and the plan is Planned again.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
final readonly class CancelPlanReviewCommand extends PlanCommand
{
    public function __construct(public string $planId) {}
}
