<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[CommandTest(AddInboxMemberCommand::class)]
final class AddInboxMemberTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_an_actor_is_added(): void
    {
        $inbox = $this->inboxWith();
        $member = $this->newActor();

        $this->recordEvents();

        $this->dispatch(new AddInboxMemberCommand($inbox->id, $member->getKey()));

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $member->getKey(),
        ]);

        $this->assertRaised(InboxMemberAdded::class, fn (InboxMemberAdded $event) => $event->memberId === $member->getKey());
    }

    public function test_a_member_is_not_added_twice(): void
    {
        $member = $this->newActor();
        $inbox = $this->inboxWith($member);

        $this->assertThrows(
            fn () => $this->dispatch(new AddInboxMemberCommand($inbox->id, $member->getKey())),
            InboxRefused::class,
        );
    }
}
