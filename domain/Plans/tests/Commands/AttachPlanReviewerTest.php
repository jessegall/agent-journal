<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\States\Contracts\StateBuilder;
use Domain\Plans\Commands\AttachPlanReviewer\AttachPlanReviewerCommand;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;
use Domain\Plans\Tests\Fixtures\PlanFixtures;
use Domain\Plans\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;

/**
 * A reviewing agent gets the review on its stack; a user reviewer has no stack and is passed over.
 */
#[TestsCommand(AttachPlanReviewerCommand::class)]
final class AttachPlanReviewerTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['plans', 'phases', 'phase_tasks', 'number_groups', 'agent_stacks', 'shell_receipts'];

    public function test_an_agent_reviewer_gets_the_review_and_a_user_reviewer_nothing(): void
    {
        $this->journal->owner()->agent('Reviewer')->user('Ada');
        $plan = $this->journal->fixtures(PlanFixtures::class)->createPlan('Release');
        $reviewer = $this->journal->actorCalled('Reviewer');
        $user = $this->journal->actorCalled('Ada');

        $this->journal->run(new AttachPlanReviewerCommand($plan->id, $plan->number, $reviewer));
        $this->journal->run(new AttachPlanReviewerCommand($plan->id, $plan->number, $user));

        $review = $this->app->make(StateBuilder::class)->make(new PlanReviewStart($plan->id, $plan->number));
        $this->journal->stateOn('Reviewer', $review, fn (StateHandle $reviewing) => $reviewing);
    }
}
