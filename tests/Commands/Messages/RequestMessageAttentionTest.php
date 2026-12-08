<?php

declare(strict_types=1);

namespace Tests\Commands\Messages;

use App\Messages\Commands\RequestMessageAttention\RequestMessageAttentionCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\States\StartPayloads\InboxReading;
use App\States\StateBuilder;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A message sent to an inbox readies every other agent attached to it: the inbox's reading state goes on the agent's
 * stack in the send's own transaction, and the sender gets none.
 */
#[TestsCommand(RequestMessageAttentionCommand::class)]
final class RequestMessageAttentionTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'messages', 'message_reads'];

    public function test_the_recipient_reads_from_its_stack_and_the_sender_gets_nothing(): void
    {
        $this->journal->owner()->agent('Planner')->agent('Writer')->sharedInbox('Writer', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Writer', 'Planner');

        $id = $this->journal->actAs('Writer')->run(new SendMessageCommand($inbox->id, 'Build it.'))->get()->id;
        $this->journal->asSystem(
            new RequestMessageAttentionCommand(
                agent: $this->journal->actorCalled('Planner'),
                inboxId: $inbox->id,
                messageId: $id,
            ),
        );

        $states = $this->app->make(StateBuilder::class);
        $plannerReading = $states->make(new InboxReading($inbox->id, $this->journal->agentCalled('Planner')->id));
        $writerReading = $states->make(new InboxReading($inbox->id, $this->journal->agentCalled('Writer')->id));
        $this->journal->stateOn('Planner', $plannerReading, fn (StateHandle $reading) => $reading)
            ->assertNoFrame('Writer', $writerReading);
    }
}
