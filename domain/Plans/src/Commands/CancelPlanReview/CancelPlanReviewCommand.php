<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlanReview;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Withdraws a plan's review before a decision: the edition records the withdrawal and the plan is Planned again.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(CancelPlanReviewHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Edit)]
final readonly class CancelPlanReviewCommand extends PlanCommand
{
    public function __construct(public string $planId) {}
}
