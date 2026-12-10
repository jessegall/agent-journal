<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\States;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\StateBuilder;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Events\SequenceEnded;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Support\States\FollowSequenceState;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;
use Domain\Sequences\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * The follow-sequence state on the real engine: it holds the agent's stop with the step in hand, moves on with each
 * step its run reaches, and ends with its run.
 */
#[TestsState(FollowSequenceState::class)]
final class FollowSequenceStateTest extends TestCase
{
    use CommitsHookRecords;

    private const string RUN = 'run-1';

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

        $this->journal->owner()->agent('Writer')->pushState('Writer', $this->following());
    }

    public function test_a_running_step_refuses_the_stop(): void
    {
        $this->journal->stateOn('Writer', $this->following(), fn (StateHandle $following) => $following->steps(
            [SessionHook::stop()],
            fn (StateAssert $state) => $state->replies(ReplyType::Deny),
        ));
    }

    public function test_the_refused_stop_names_the_step_in_hand_and_the_next_once_the_run_reaches_it(): void
    {

        $this->journal->stateOn('Writer', $this->following(), fn (StateHandle $following) => $following
            ->steps([SessionHook::stop('turn-1')], fn (StateAssert $state) => $state->refuses('Read the brief'))
            ->steps(
                [new SequenceStepReached(self::RUN, $this->follower(), 2), SessionHook::stop('turn-2')],
                fn (StateAssert $state) => $state->refuses('Write the code'),
            ));
    }

    public function test_hearing_the_next_step_moves_it_on_and_another_run_does_not(): void
    {
        $this->journal->stateOn('Writer', $this->following(), fn (StateHandle $following) => $following->steps(
            [
                new SequenceStepReached('run-2', $this->follower(), 3),
                new SequenceStepReached(self::RUN, $this->follower(), 2),
            ],
            fn (StateAssert $state) => $state->where('currentStep', 2),
        ));
    }

    public function test_the_end_of_its_run_ends_it_and_another_run_does_not(): void
    {
        $this->journal->stateOn('Writer', $this->following(), fn (StateHandle $following) => $following
            ->event(
                new SequenceEnded('run-2', $this->follower(), SequenceRunStatus::Finished),
                fn (StateAssert $state) => $state->isLive(),
            )
            ->event(
                new SequenceEnded(self::RUN, $this->follower(), SequenceRunStatus::Finished),
                fn (StateAssert $state) => $state->isFinished(),
            ));
    }

    /**
     * A run of three steps at its first, held in memory only: the state keeps what it needs of it in its own values.
     */
    private function following(): AgentState
    {
        $run = new SequenceRun();
        $run->id = self::RUN;
        $run->number = 4;

        $run->steps = [
            'Read the brief',
            'Write the code',
            'Run the tests',
        ];

        $run->current_step = 1;

        return $this->app->make(StateBuilder::class)->make(new SequenceRunStart($run));
    }

    private function follower(): ActorReference
    {
        return $this->journal->actorCalled('Writer');
    }
}
