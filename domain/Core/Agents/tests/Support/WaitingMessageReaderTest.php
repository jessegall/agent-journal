<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Support\WaitingMessageReader;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WaitingMessageReader::class)]
final class WaitingMessageReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    public function test_a_single_reply_reads_at_most_one_message_when_other_messages_are_unread(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $writer = $this->actor();
        $reader = $this->newActor();
        $inbox = $this->inboxWith($writer, $reader);
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->send($inbox->id, 'Does this wait?');

        foreach (range(1, 6) as $number) {
            $inboxes->send($inbox->id, "Other message {$number}");
        }

        $reply = new ReplyToMessage($reader->actorId(), $inbox->id, $message->id);
        $waiting = $this->app->make(WaitingMessageReader::class);
        $rows = $this->recordsReadFrom('messages', fn () => $this->assertTrue($waiting->isWaiting($reply)));

        $this->assertLessThanOrEqual(1, $rows);

        $read = new ReadMessagesCommand([$inbox->id], [$message->id => $message->version]);
        $this->asActor($reader, fn () => $this->dispatch($read));

        $this->assertFalse($waiting->isWaiting($reply));
    }
}
