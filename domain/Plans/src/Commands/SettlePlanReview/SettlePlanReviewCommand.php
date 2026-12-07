<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\SettlePlanReview;

use App\Bus\Attributes\HandledBy;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\PlanCommand;

/**
 * Settles the review of one plan. Only ApprovePlanReview, RequestPlanChanges run it.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(SettlePlanReviewHandler::class)]
final readonly class SettlePlanReviewCommand extends PlanCommand
{
    public function __construct(public string $planId, public string $editionId, public PlanReviewStatus $decision) {}
}
