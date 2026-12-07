<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanReview;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Puts a planned plan up for review by its reviewers, one or more: the plan reads Reviewing, and neither it, its phases nor its
 * tasks change until the review is decided or cancelled; a reviewing plan does not start.
 *
 * @extends PlanCommand<RecordIdentity>
 */
#[HandledBy(RequestPlanReviewHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Edit)]
final readonly class RequestPlanReviewCommand extends PlanCommand
{
    /**
     * @param  non-empty-list<ActorReference>  $reviewers
     */
    public function __construct(public string $planId, public array $reviewers) {}
}
