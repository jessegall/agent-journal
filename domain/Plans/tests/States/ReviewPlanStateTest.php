<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\States;

use App\Drivers\Hooks\Enums\ReplyType;
use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Events\PlanReviewCancelled;
use Domain\Plans\Events\PlanReviewDecided;
use Domain\Plans\Support\States\ReviewPlanState;
use Domain\Plans\Support\States\StartPayloads\PlanReviewStart;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\TestId;

/**
 * The plan review state on the real engine: it holds the agent's stop and ends once the review is decided or
 * cancelled.
 */
#[TestsState(ReviewPlanState::class)]
final class ReviewPlanStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = [
        'agent_stacks',
        'shell_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->pushState('Writer', $this->reviewing());
    }

    public function test_a_review_refuses_the_stop(): void
    {
        $this->journal->stateOn('Writer', $this->reviewing(), fn (StateHandle $reviewing) => $reviewing->steps(
            [SessionHook::stop()],
            fn (StateAssert $state) => $state->replies(ReplyType::Deny),
        ));
    }

    public function test_the_review_ends_when_it_is_decided(): void
    {
        $this->journal->stateOn('Writer', $this->reviewing(), fn (StateHandle $reviewing) => $reviewing->event(
            new PlanReviewDecided(TestId::of(5), 'edition-1', PlanReviewStatus::Approved),
            fn (StateAssert $state) => $state->isFinished(),
        ));
    }

    public function test_the_review_ends_when_it_is_cancelled_and_not_for_another_plan(): void
    {
        $this->journal->stateOn('Writer', $this->reviewing(), fn (StateHandle $reviewing) => $reviewing
            ->event(
                new PlanReviewCancelled(TestId::of(6), 'edition-1'),
                fn (StateAssert $state) => $state->isLive(),
            )
            ->event(
                new PlanReviewCancelled(TestId::of(5), 'edition-1'),
                fn (StateAssert $state) => $state->isFinished(),
            ));
    }

    private function reviewing(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(new PlanReviewStart(TestId::of(5), 12));
    }
}
