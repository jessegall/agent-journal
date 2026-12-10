<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\SettlePlanReview;

use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\PlanCommand;

/**
 * Settles the review of one plan. Only ApprovePlanReview, RequestPlanChanges run it.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
final readonly class SettlePlanReviewCommand extends PlanCommand
{
    public function __construct(public string $planId, public string $editionId, public PlanReviewStatus $decision) {}
}
