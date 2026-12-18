<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\InboxesApi;

#[CommandTest(ReadMessagesCommand::class)]
final class ReadMessagesTest extends EngineTestCase
{
    public function test_only_the_named_messages_are_read(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$writer, $reader]);
        $write = fn (string $body) => $inboxes->createMessage($inbox->id, body: $body);

        $first = $this->asActor($writer, fn () => $write('First'));
        $second = $this->asActor($writer, fn () => $write('Second'));

        $this->dispatch(new ReadMessagesCommand($inbox->id, [$first->id]));

        $this->assertSame([$second->id], $inboxes->unreadMessageIdsOf($inbox->id, $reader));
    }

    public function test_someone_outside_the_inbox_reads_its_messages_too(): void
    {
        $writer = $this->newActor();

        $this->actor();

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$writer]);
        $message = $this->asActor($writer, fn () => $inboxes->createMessage($inbox->id, body: 'Open'));

        $this->dispatch(new ReadMessagesCommand($inbox->id, [$message->id]));

        $this->assertDatabaseCount('message_readers', 1);
    }
}
