<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[CommandTest(RemoveInboxMemberCommand::class)]
final class RemoveInboxMemberTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_is_removed(): void
    {
        $member = $this->newActor();
        $inbox = $this->inboxWith($member);

        $this->recordEvents();

        $this->dispatch(new RemoveInboxMemberCommand($inbox->id, $member->actorId()));

        $this->assertDatabaseMissing('inbox_members', ['actor_id' => $member->actorId()]);
        $this->assertRaised(InboxMemberRemoved::class);
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->inboxWith();

        $this->assertThrows(
            fn () => $this->dispatch(new RemoveInboxMemberCommand($inbox->id, $this->newActor()->actorId())),
            InboxRefused::class,
        );
    }
}
