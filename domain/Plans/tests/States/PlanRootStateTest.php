<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\States;

use App\States\Contracts\StateBuilder;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Support\States\PlanRootState;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * A reviewing agent gets the review on its stack; a user reviewer has no stack and is passed over.
 */
#[TestsState(PlanRootState::class)]
final class PlanRootStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['plans', 'phases', 'phase_tasks', 'number_groups', 'agent_stacks', 'shell_receipts'];

    public function test_an_agent_reviewer_gets_the_review_and_a_user_reviewer_nothing(): void
    {
        $this->journal->owner()->agent('Reviewer')->user('Ada');
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)->createPlan('Release');
        $reviewer = $this->journal->actorCalled('Reviewer');
        $user = $this->journal->actorCalled('Ada');

        $this->journal->run(new RequestPlanReviewCommand($plan->id, [$reviewer, $user]));

        $review = $this->app->make(StateBuilder::class)->make(new PlanReviewStart($plan->id, $plan->number));
        $this->journal->stateOn('Reviewer', $review, fn (StateHandle $reviewing) => $reviewing);
    }
}
