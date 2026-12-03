<?php

declare(strict_types=1);

namespace Tests\States;

use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\States\MessageRootState;
use App\States\StartPayloads\InboxReading;
use App\States\StartPayloads\ReplyMessageStart;
use App\States\StateBuilder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

#[TestsState(MessageRootState::class)]
final class MessageRootStateTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'messages', 'message_reads', 'message_handlings', 'inbox_members'];

    public function test_a_message_is_read_then_answered_through_the_stack(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $agent = $this->journal->agentCalled('Planner');
        $states = $this->app->make(StateBuilder::class);

        $messageId = $this->journal->actAs('Owner')->run(new SendMessageCommand($inbox->id, 'Plan the release.'));
        $reading = $states->make(new InboxReading($inbox->id, $agent->id));
        $this->journal->stateOn('Planner', $reading, fn (StateHandle $state) => $state);

        $message = Message::findWithId($messageId);
        $replying = $states->make(new ReplyMessageStart($message, $agent->id));
        $this->journal->assertNoFrame('Planner', $replying);

        $this->journal->actAs('Planner')->run(new ReadMessageCommand($messageId));

        $this->journal->stateOn('Planner', $replying, fn (StateHandle $state) => $state);
        $this->journal->run(new SendMessageCommand($inbox->id, 'The release is planned.', $message->number));
        $this->journal->stateOn('Planner', $replying, fn (StateHandle $state) => $state->steps([], fn (StateAssert $reply) => $reply->isFinished()));
    }
}
