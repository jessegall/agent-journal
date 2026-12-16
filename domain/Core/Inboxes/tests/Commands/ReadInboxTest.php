<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ReadInbox\ReadInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesApi;

#[CommandTest(ReadInboxCommand::class)]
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

        $messageIds = $inboxes->unreadMessageIdsOf($inbox->id, $reader);

        $this->recordEvents();

        $this->dispatch(new ReadInboxCommand($inbox->id, $messageIds));
        $this->dispatch(new ReadInboxCommand($inbox->id, $messageIds));

        $this->assertRaised(MessageRead::class, fn (MessageRead $read): bool => $read->readerId === $reader->getKey());
        $this->assertSame([], $inboxes->unreadMessageIdsOf($inbox->id, $reader));
        $this->assertDatabaseCount('message_readers', 2);
    }

    public function test_a_message_the_reader_was_not_shown_stays_unread(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$writer, $reader]);
        $shown = $this->asActor($writer, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Shown'])));
        $unseen = $this->asActor($writer, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Unseen'])));

        $this->dispatch(new ReadInboxCommand($inbox->id, [$shown->id]));

        $this->assertSame([$unseen->id], $inboxes->unreadMessageIdsOf($inbox->id, $reader));
    }

    public function test_a_hidden_inbox_is_shown_again(): void
    {
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$reader]);

        $inboxes->updateMember($inbox->id, UpdateInboxMemberData::from(['isHidden' => true]));

        $this->recordEvents();

        $this->dispatch(new ReadInboxCommand($inbox->id, []));

        $this->assertDatabaseHas('inbox_members', ['actor_id' => $reader->getKey(), 'is_hidden' => false]);
        $this->assertRaised(InboxMemberUpdated::class);
    }

    public function test_the_inbox_read_last_comes_before_the_inboxes_opened_before_it(): void
    {
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(CreateInboxData::from(['label' => 'First']), [$reader]);

        $this->travel(1)->seconds();

        $second = $inboxes->create(CreateInboxData::from(['label' => 'Second']), [$reader]);

        $this->travel(1)->seconds();

        $third = $inboxes->create(CreateInboxData::from(['label' => 'Third']), [$reader]);

        $this->travel(1)->seconds();

        $this->dispatch(new ReadInboxCommand($first->id, []));

        $lastOpened = $inboxes->lastOpenedWithUnreadCounts($reader, $third->id, 3);

        $this->assertSame([$third->id, $first->id, $second->id], $lastOpened->modelKeys());
    }

    public function test_an_inbox_the_actor_is_no_member_of_is_refused(): void
    {
        $this->actor();

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), []);
        $stranger = $this->newActor();

        $this->assertThrows(
            fn () => $this->asActor($stranger, fn () => $this->dispatch(new ReadInboxCommand($inbox->id, []))),
            InboxRefused::class,
        );
    }
}
