<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\RequestPlanChanges\RequestPlanChangesCommand;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A reviewer asks for changes to the open review of a plan with a reason: the review keeps the decision and reason,
 * and the plan is planned again; a review already decided is refused with its outcome.
 */
#[TestsCommand(RequestPlanChangesCommand::class)]
final class RequestPlanChangesTest extends TestCase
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

        $this->journal->run(new RequestPlanReviewCommand($this->plan->id, [$this->journal->actorCalled('Owner')]));
    }

    public function test_changes_requested_for_keep_the_reason_and_plan_the_plan_again(): void
    {
        $decisionReason = 'Split the second phase.';
        $key = (string) Str::uuid();

        $reviewId = $this->journal->run(
            new RequestPlanChangesCommand($this->plan->id, 1, $key, $decisionReason),
            $key,
        )->get()->id;

        $review = PlanReviewEdition::query()->findOrFail($reviewId);

        $this->assertSame(
            [PlanReviewStatus::ChangesRequested, $decisionReason, PlanStatus::Planned],
            [$review->status, $review->decision_reason, $this->plan->refresh()->status],
        );
    }

    public function test_a_decided_review_is_refused(): void
    {
        $key = (string) Str::uuid();
        $this->journal->run(new RequestPlanChangesCommand($this->plan->id, 1, $key, 'Split it.'), $key);

        $this->assertThrows(
            fn () => $this->journal->run(
                new RequestPlanChangesCommand($this->plan->id, 1, (string) Str::uuid(), 'Again.'),
            ),
            PlanReviewRefused::class,
        );
    }
}
