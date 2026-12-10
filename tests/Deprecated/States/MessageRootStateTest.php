<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Events\MessageHandlingDelivered;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\Deprecated\Sessions\Events\SessionOpened;
use App\Deprecated\Sessions\Events\TurnWorkArrived;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\MessageRootState;
use App\Deprecated\States\StartPayloads\InboxReading;
use App\Deprecated\States\StartPayloads\ReplyMessageStart;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use Tests\Fixtures\Hooks\ScriptedState;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\RegistersTestStates;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\Seeding\StateStack;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

#[TestsState(MessageRootState::class)]
final class MessageRootStateTest extends TestCase
{
    use CommitsHookRecords;
    use RegistersTestStates;

    private const array TABLES = ['agent_stacks', 'messages', 'message_reads', 'message_handlings', 'inbox_members'];

    public function test_reading_a_granted_message_starts_reply_work(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $agent = $this->journal->agentCalled('Planner');
        $states = $this->app->make(StateBuilder::class);

        $messageId = $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Plan the release.'))->get()->id;
        $reading = $states->make(new InboxReading($inbox->id, $agent->id));
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state);

        $message = Message::query()->findOrFail($messageId);
        $replying = $states->make(new ReplyMessageStart($message, $agent->id));
        $this->journal->assertNoFrame('Planner', $replying);

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($inbox->id, $messageId));

        $this->journal->stateOn('Planner', $replying, fn (StateHandle $state) => $state);
        $this->journal->run(new SendMessageCommand($inbox->id, 'The release is planned.', $message->number));
        $this->journal->stateOn('Planner', $replying, fn (StateHandle $state) => $state->steps([], fn (StateAssert $reply) => $reply->isFinished()));
    }

    public function test_reading_a_granted_message_records_delivery_when_its_reply_frame_is_already_live(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $agent = $this->journal->agentCalled('Planner');
        $states = $this->app->make(StateBuilder::class);
        $message = $this->journal->postMessage('Owner', $inbox, 'Plan the release.');
        $replying = $states->make(new ReplyMessageStart($message, $agent->id));
        $this->journal->pushState('Planner', $replying)->observeEvents(MessageHandlingDelivered::class);

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($message->inbox_id, $message->id));

        $this->journal->stateOn('Planner', $replying, fn (StateHandle $state) => $state->steps(
            [],
            fn (StateAssert $reply) => $reply->isLive(),
        ));
        $this->journal->assertEventCount(MessageHandlingDelivered::class, 1);
        $this->assertNotNull(MessageHandling::query()->sole()->delivered_at);
    }

    #[TimeLimit(seconds: 10, reason: 'Fills a persisted stack to one frame short of its depth limit.')]
    public function test_recovery_keeps_the_first_reader_and_leaves_the_next_inbox_pending_at_capacity(): void
    {
        $this->registerTestState('test.recovery.blocker', ScriptedState::class);
        $this->journal->owner()->user('Guest')->agent('Planner')
            ->sharedInbox('Owner', 'Planner')->sharedInbox('Guest', 'Planner');
        $session = $this->journal->sessionCalled('Planner');
        $stack = new StateStack($this->app, $session->target);
        $states = $this->app->make(StateBuilder::class);
        $root = $states->makeAs(MessageRootState::class, new SessionStart($session->target));

        $depth = count($stack->stack()->frameIds());

        for ($position = $depth; $position < AgentStack::DEPTH_LIMIT - 1; $position++) {
            $this->journal->pushState($session, ScriptedState::passing());
        }

        $ownerInbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $guestInbox = $this->journal->sharedInboxOf('Guest', 'Planner');
        $this->journal->postMessage('Owner', $ownerInbox, 'Plan the release.');
        $this->journal->postMessage('Guest', $guestInbox, 'Read the release notes.');
        $firstId = min($ownerInbox->id, $guestInbox->id);
        $otherId = max($ownerInbox->id, $guestInbox->id);
        $first = $states->make(new InboxReading($firstId, $session->agent_id));
        $other = $states->make(new InboxReading($otherId, $session->agent_id));

        $opened = new SessionOpened($session->agent_id, $session->id);
        $this->journal->stateOn($session, $root, fn (StateHandle $state) => $state->event(
            $opened,
            fn (StateAssert $reply) => $reply->pushed($first)->where('lastInboxId', $firstId),
        ))->assertNoFrame($session, $other);

        $sender = $otherId === $ownerInbox->id ? 'Owner' : 'Guest';
        $this->journal->observeEvents(TurnWorkArrived::class)
            ->actAs($sender)->run(new SendMessageCommand($otherId, 'More release work.'));
        $this->journal->assertEventCount(TurnWorkArrived::class, 0)->assertNoFrame($session, $other);
    }

    public function test_open_recovery_pushes_reading_work_only_in_the_session_that_opened(): void
    {
        $this->journal->owner()->idleAgent('Planner')->sharedInbox('Owner', 'Planner')
            ->startSession('Planner', 'First')->startSession('Planner', 'Second');
        $first = $this->journal->sessionCalled('First');
        $other = $this->journal->sessionCalled('Second');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $this->journal->postMessage('Owner', $inbox, 'Plan the release.');
        $states = $this->app->make(StateBuilder::class);
        $root = $states->makeAs(MessageRootState::class, new SessionStart($first->target));
        $reading = $states->make(new InboxReading($inbox->id, $first->agent_id));

        $opened = new SessionOpened($first->agent_id, $first->id);
        $this->journal->stateOn($first, $root, fn (StateHandle $state) => $state->event(
            $opened,
            fn (StateAssert $reply) => $reply->pushed($reading),
        ))->assertNoFrame($other, $reading);
    }
}
