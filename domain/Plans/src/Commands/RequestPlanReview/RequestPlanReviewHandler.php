<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanReview;

use App\Bus\Attributes\AtomicChildren;
use Domain\Plans\Commands\AttachPlanReviewer\AttachPlanReviewerCommand;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Generator;

#[AtomicChildren('Each reviewer gets the review on its stack with the request.')]
final readonly class RequestPlanReviewHandler extends PlanCommandHandler
{
    /**
     * The new review's id: under the plan's structure lock a planned plan gets its review row, then reads Reviewing.
     *
     * @return Generator<int, AttachPlanReviewerCommand, null, string>
     *
     * @throws PlanReviewRefused
     */
    public function handle(RequestPlanReviewCommand $command): Generator
    {
        $plan = Plan::findLockedStructure($command->planId);
        $review = PlanReviewEdition::create($plan, $command->dispatchedBy());
        $plan->openReview($review->id, $command->reviewers);

        foreach ($command->reviewers as $reviewer) {
            yield new AttachPlanReviewerCommand($plan->id, $plan->number, $reviewer);
        }

        return $review->id;
    }
}
