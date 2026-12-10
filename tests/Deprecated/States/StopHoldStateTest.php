<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Messages\Events\MessageSent;
use App\Deprecated\Sessions\Events\StopHoldReleased;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\StartPayloads\StopHoldStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\States\StopHoldState;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The hold a Stop puts on a session, on the real engine: it ends on a user's message in a conversation the agent is in, but
 * not on an agent's message nor on one in another chat.
 */
#[TestsState(StopHoldState::class)]
final class StopHoldStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->agent('Other')->sharedInbox('Owner', 'Writer')->sharedInbox('Owner', 'Other');
    }

    public function test_a_users_message_in_its_agents_conversation_ends_the_hold(): void
    {
        $inbox = $this->journal->sharedInboxOf('Owner', 'Writer');
        $elsewhere = $this->journal->sharedInboxOf('Owner', 'Other');

        $this->journal
            ->pushState('Writer', $this->hold())
            ->stateOn('Writer', $this->hold(), fn (StateHandle $hold) => $hold
                ->event(
                    new MessageSent('sent-1', $inbox->id, 1, null, $this->journal->actorCalled('Other')),
                    fn (StateAssert $state) => $state->where('isReleased', false)->isLive(),
                )
                ->event(
                    new MessageSent('sent-2', $elsewhere->id, 1, null, $this->journal->actorCalled('Owner')),
                    fn (StateAssert $state) => $state->where('isReleased', false)->isLive(),
                )
                ->event(
                    new MessageSent('sent-3', $inbox->id, 2, null, $this->journal->actorCalled('Owner')),
                    fn (StateAssert $state) => $state->isFinished(),
                ));
    }

    public function test_only_the_release_of_the_same_hold_ends_it(): void
    {
        $writer = $this->journal->agentCalled('Writer');
        $session = $this->journal->sessionOf('Writer')->id;

        $this->journal
            ->pushState('Writer', $this->hold())
            ->stateOn('Writer', $this->hold(), fn (StateHandle $hold) => $hold
                ->event(
                    new StopHoldReleased($writer->id, $session, 'an-earlier-hold'),
                    fn (StateAssert $state) => $state->isLive(),
                )
                ->event(new StopHoldReleased($writer->id, $session, 'hold-1'), fn (StateAssert $state) => $state->isFinished()));
    }

    private function hold(): AgentState
    {
        $writer = $this->journal->agentCalled('Writer');

        return $this->app->make(StateBuilder::class)->makeAs(
            StopHoldState::class,
            new StopHoldStart(new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id), 'hold-1'),
        );
    }
}
