<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanReview;

use App\Actors\ActorReference;
use App\Support\Data\RecordIdentity;
use Domain\Plans\PlanCommand;

/**
 * Puts a planned plan up for review by its reviewers, one or more: the plan reads Reviewing, and neither it, its phases nor its
 * tasks change until the review is decided or cancelled; a reviewing plan does not start.
 *
 * @extends PlanCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class RequestPlanReviewCommand extends PlanCommand
{
    /**
     * @param  non-empty-list<ActorReference>  $reviewers
     */
    public function __construct(public string $planId, public array $reviewers) {}
}
