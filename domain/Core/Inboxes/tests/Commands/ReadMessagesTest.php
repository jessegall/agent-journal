<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Facades\DB;

#[CommandTest(ReadMessagesCommand::class)]
final class ReadMessagesTest extends EngineTestCase
{
    public function test_only_the_named_messages_are_read(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(Inboxes::class);
        $inbox = $inboxes->create(label: 'Team', members: [$writer, $reader]);
        $write = fn (string $body) => $inboxes->send($inbox->id, $body);

        $first = $this->asActor($writer, fn () => $write('First'));
        $second = $this->asActor($writer, fn () => $write('Second'));

        $this->dispatch(new ReadMessagesCommand($inbox->id, [$first->id]));

        $this->assertSame([$second->id], $inboxes->messageHeaders(MessageFilters::inInbox($inbox->id)->unreadBy($reader))->keys()->all());
    }

    public function test_someone_outside_the_inbox_reads_its_messages_too(): void
    {
        $writer = $this->newActor();

        $this->actor();

        $inboxes = $this->domain(Inboxes::class);
        $inbox = $inboxes->create(label: 'Team', members: [$writer]);
        $message = $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'Open'));

        $this->dispatch(new ReadMessagesCommand($inbox->id, [$message->id]));

        $this->assertDatabaseCount('message_readers', 1);
    }

    public function test_many_messages_are_recorded_with_as_many_writes_as_one_and_each_is_announced(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(Inboxes::class);
        $inbox = $inboxes->create(label: 'Team', members: [$writer, $reader]);
        $write = fn (int $number): string => $inboxes->send($inbox->id, "Message {$number}")->id;
        $messageIds = $this->asActor($writer, fn (): array => array_map($write, range(1, 12)));

        $this->recordEvents();

        $queriesForOne = $this->queriesOfReading($inbox->id, [$messageIds[0]]);
        $queriesForRest = $this->queriesOfReading($inbox->id, $messageIds);

        $this->assertSame($queriesForOne, $queriesForRest);
        $this->assertDatabaseCount('message_readers', 12);
        $this->assertDatabaseCount('message_receipts', 12);

        foreach ($messageIds as $messageId) {
            $this->assertRaised(MessageRead::class, static fn (MessageRead $event): bool => $event->messageId === $messageId);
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

        $this->dispatch(new ReadMessagesCommand($inboxId, $messageIds));

        return count(DB::getQueryLog());
    }
}
