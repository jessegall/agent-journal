<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ReadInbox\ReadInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(ReadInboxCommand::class)]
final class ReadInboxTest extends EngineTestCase
{
    public function test_every_message_of_another_actor_is_read_once(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$writer, $reader]);

        $this->asActor($writer, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'First'])));
        $this->asActor($writer, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Second'])));

        $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Mine']));

        $this->recordEvents();

        $this->dispatch(new ReadInboxCommand($inbox->id));
        $this->dispatch(new ReadInboxCommand($inbox->id));

        $this->assertRaised(MessageRead::class, fn (MessageRead $read): bool => $read->readerId === $reader->getKey());
        $this->assertSame([], $inboxes->unreadMessageIdsOf($inbox->id, $reader));
        $this->assertDatabaseCount('message_readers', 2);
    }

    public function test_a_hidden_inbox_is_shown_again(): void
    {
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$reader]);

        $inboxes->updateMember($inbox->id, UpdateInboxMemberData::from(['isHidden' => true]));

        $this->recordEvents();

        $this->dispatch(new ReadInboxCommand($inbox->id));

        $this->assertDatabaseHas('inbox_members', ['actor_id' => $reader->getKey(), 'is_hidden' => false]);
        $this->assertRaised(InboxMemberUpdated::class);
    }

    public function test_an_inbox_the_actor_is_no_member_of_is_refused(): void
    {
        $this->actor();

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), []);
        $stranger = $this->newActor();

        $this->assertThrows(
            fn () => $this->asActor($stranger, fn () => $this->dispatch(new ReadInboxCommand($inbox->id))),
            InboxRefused::class,
        );
    }
}
