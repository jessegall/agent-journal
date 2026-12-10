<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApprovePlanReview;

use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;

/**
 * Approves the edition of a plan's review the decider read, once it is certified as the plan's current content; the
 * plan is Planned again and starting it stays a separate action. A repeat under the same key returns the first
 * receipt.
 *
 * @extends PlanCommand<RecordIdentity>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class ApprovePlanReviewCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $editionNumber,
        public string $requestKey,
    ) {}
}
