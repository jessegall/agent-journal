<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApprovePlanReview;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Approves the edition of a plan's review the decider read, once it is certified as the plan's current content; the
 * plan is Planned again and starting it stays a separate action. A repeat under the same key returns the first
 * receipt.
 *
 * @extends PlanCommand<RecordIdentity>
 */
#[HandledBy(ApprovePlanReviewHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Admin)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class ApprovePlanReviewCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
        public int $editionNumber,
        public string $requestKey,
    ) {}
}
