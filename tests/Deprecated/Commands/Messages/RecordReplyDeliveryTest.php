<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Deprecated\Actors\ActorReference;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\RecordReplyDelivery\RecordReplyDeliveryCommand;
use App\Messages\Events\MessageHandlingDelivered;
use App\Messages\Models\MessageHandling;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

#[TestsCommand(RecordReplyDeliveryCommand::class)]
final class RecordReplyDeliveryTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'messages', 'message_reads', 'message_handlings', 'inbox_members'];

    public function test_a_receipt_is_recorded_once_for_eligible_reply_work(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $actor = ActorReference::of($this->journal->agentCalled('Planner'));
        $message = $this->journal->postMessage('Owner', $inbox, 'Plan the release.');
        $record = new RecordReplyDeliveryCommand($message->inbox_id, $message->id, $actor);
        $this->journal->observeEvents(MessageHandlingDelivered::class);

        $this->journal->actAs('Planner')->run($record);
        $this->journal->assertEventCount(MessageHandlingDelivered::class, 0);

        $this->journal->run(new ReadMessageCommand($message->inbox_id, $message->id));
        $grant = MessageHandling::query()->sole();
        $this->assertNotNull($grant->delivered_at);

        $this->journal->run($record);
        $this->journal->assertEventCount(MessageHandlingDelivered::class, 1);
        $this->assertEquals($grant->delivered_at, $grant->fresh()->delivered_at);
    }
}
