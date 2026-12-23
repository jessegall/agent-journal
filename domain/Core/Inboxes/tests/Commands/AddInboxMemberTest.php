<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\JournalActor;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddInboxMemberCommand::class)]
final class AddInboxMemberTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_an_actor_is_added(): void
    {
        $inbox = $this->inboxWith();
        $member = $this->newActor();

        $this->recordEvents();

        $this->dispatch(new AddInboxMemberCommand($inbox->id, $member->actorId()));

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $member->actorId(),
        ]);

        $this->assertRaised(
            InboxMemberAdded::class,
            fn (InboxMemberAdded $event) => $event->memberId === $member->actorId(),
        );
    }

    public function test_a_member_is_not_added_twice(): void
    {
        $member = $this->newActor();
        $inbox = $this->inboxWith($member);

        $this->assertThrows(
            fn () => $this->dispatch(new AddInboxMemberCommand($inbox->id, $member->actorId())),
            InboxRefused::class,
        );
    }

    public function test_the_journal_itself_is_no_member_of_an_inbox(): void
    {
        $inbox = $this->inboxWith();

        $this->assertThrows(
            fn () => $this->dispatch(new AddInboxMemberCommand($inbox->id, JournalActor::ID)),
            InboxRefused::class,
            __('inboxes.inbox_refused.journal_is_no_member'),
        );
    }
}
