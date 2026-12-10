<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\CancelPlanReview\CancelPlanReviewCommand;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * Whoever asked for a review cancels it: the review is kept as cancelled by them and the plan is planned again; a
 * plan with no review open is refused.
 */
#[TestsCommand(CancelPlanReviewCommand::class)]
final class CancelPlanReviewTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'plans',
        'plan_review_editions',
        'shell_receipts',
        'number_groups',
    ];

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $this->plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->createPlan('Release', 'Ship it.', PlanType::Build);
    }

    public function test_a_cancelled_review_is_kept_as_cancelled_and_the_plan_is_planned_again(): void
    {
        $reviewId = $this->journal->run(
            new RequestPlanReviewCommand($this->plan->id, [$this->journal->actorCalled('Owner')]),
        )->get()->id;

        $this->journal->run(new CancelPlanReviewCommand($this->plan->id));

        $review = PlanReviewEdition::query()->findOrFail($reviewId);

        $this->assertSame(
            [PlanReviewStatus::Cancelled, $this->journal->ownerUser()->id, PlanStatus::Planned],
            [$review->status, $review->decided_by_id, $this->plan->refresh()->status],
        );
    }

    public function test_a_plan_with_no_review_open_is_refused(): void
    {
        $expectedMessage = PlanReviewRefused::notReviewing($this->plan->number, PlanStatus::Planned->value)->getMessage();
        $this->assertThrows(
            fn () => $this->journal->run(new CancelPlanReviewCommand($this->plan->id)),
            PlanReviewRefused::class,
            $expectedMessage,
        );
    }
}
