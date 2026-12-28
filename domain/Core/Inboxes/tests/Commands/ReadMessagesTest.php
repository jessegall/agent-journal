<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadMessagesCommand::class)]
final class ReadMessagesTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_only_the_named_messages_are_read(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$writer, $reader]);
        $write = $inboxes->send($inbox->id, ?);

        $first = $this->asActor($writer, fn () => $write('First'));
        $second = $this->asActor($writer, fn () => $write('Second'));

        $this->dispatch(new ReadMessagesCommand([$inbox->id], [$first->id => 1]));

        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($reader);
        $actual = $inboxes->findMessages($filters, new MessageHeaders())->keys()->all();

        $this->assertSame(
            [$second->id],
            $actual,
        );
    }

    public function test_a_message_changed_since_it_was_shown_stays_unread(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', $writer, $reader);
        $shown = $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'First'));

        $this->asActor($writer, fn () => $this->dispatch(
            new UpdateMessageCommand($inbox->id, $shown->id, UpdateMessageData::new('Second')),
        ));

        $inboxes->read($inbox->id, [$shown->id => 1]);

        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($reader);

        $this->assertSame([$shown->id], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());

        $inboxes->read($inbox->id, [$shown->id => 2]);

        $this->assertSame([], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());
    }

    public function test_messages_of_several_inboxes_are_read_at_once(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxIds = [];
        $versions = [];

        foreach (['First', 'Second'] as $label) {
            $inbox = $this->openInbox($label, $writer, $reader);
            $message = $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'Hello'));

            $inboxIds[] = $inbox->id;

            $versions[$message->id] = 1;
        }

        $this->dispatch(new ReadMessagesCommand($inboxIds, $versions));

        $this->assertDatabaseCount('message_readers', 2);
    }

    public function test_no_message_waits_for_someone_outside_the_inbox_so_reading_it_records_nothing(): void
    {
        $writer = $this->newActor();

        $this->actor();

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$writer]);
        $message = $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'Open'));

        $this->dispatch(new ReadMessagesCommand([$inbox->id], [$message->id => 1]));

        $this->assertDatabaseCount('message_readers', 0);
    }

    public function test_many_messages_are_recorded_with_no_more_queries_than_one_and_each_is_announced(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$writer, $reader]);
        $write = fn (int $number): string => $inboxes->send($inbox->id, "Message {$number}")->id;
        $messageIds = $this->asActor($writer, fn (): array => array_map($write, range(1, 12)));

        $this->recordEvents();

        $queriesForOne = $this->queriesOfReading($inbox->id, [$messageIds[0]]);
        $queriesForRest = $this->queriesOfReading($inbox->id, $messageIds);

        $this->assertLessThanOrEqual($queriesForOne, $queriesForRest);
        $this->assertDatabaseCount('message_readers', 12);
        $this->assertDatabaseCount('message_receipts', 12);

        foreach ($messageIds as $messageId) {
            $this->assertRaised(
                MessageRead::class,
                static fn (MessageRead $event): bool => $event->messageId === $messageId,
            );
        }
    }

    /**
     * How many queries it takes to read the messages.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return int
     */
    private function queriesOfReading(string $inboxId, array $messageIds): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $this->dispatch(new ReadMessagesCommand([$inboxId], array_fill_keys($messageIds, 1)));

        return count(DB::getQueryLog());
    }
}
