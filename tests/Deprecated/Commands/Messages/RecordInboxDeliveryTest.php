<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Deprecated\Actors\ActorReference;
use App\Messages\Commands\RecordInboxDelivery\RecordInboxDeliveryCommand;
use App\Messages\Events\MessageDeliveryChanged;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

#[TestsCommand(RecordInboxDeliveryCommand::class)]
final class RecordInboxDeliveryTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['messages', 'message_reads', 'inbox_members'];

    public function test_delivery_only_marks_unread_messages_on_the_readers_page(): void
    {
        $this->journal->owner()->idleAgent('Planner')->user('Guest')
            ->sharedInbox('Owner', 'Planner')->sharedInbox('Guest', 'Planner');
        $reader = ActorReference::of($this->journal->agentCalled('Planner'));
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $otherInbox = $this->journal->sharedInboxOf('Guest', 'Planner');
        $listed = $this->journal->postMessage('Owner', $inbox, 'Plan the release.');
        $later = $this->journal->postMessage('Owner', $inbox, 'Share the notes.');
        $other = $this->journal->postMessage('Guest', $otherInbox, 'Review the draft.');
        $page = new RecordInboxDeliveryCommand($inbox->id, reader: $reader, messageIds: [$listed->id, $other->id]);
        $this->journal->observeEvents(MessageDeliveryChanged::class);

        $this->journal->run($page);
        $this->journal->run($page);

        $this->assertNotNull($listed->refresh()->delivered_at);
        $this->assertNull($later->refresh()->delivered_at);
        $this->assertNull($other->refresh()->delivered_at);
        $this->journal->assertEventCount(MessageDeliveryChanged::class, 1);
    }
}
