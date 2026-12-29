<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LeaveInboxCommand::class)]
final class LeaveInboxTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_who_runs_it_is_taken_out_of_the_inbox(): void
    {
        $member = $this->newActor();
        $inbox = $this->inboxWith($member);

        $this->recordEvents();

        $this->asActor($member, fn () => $this->dispatch(new LeaveInboxCommand($inbox->id)));

        $this->assertDatabaseMissing('inbox_members', ['actor_id' => $member->actorId()]);
        $this->assertRaised(InboxMemberRemoved::class);
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->inboxWith();

        $this->assertThrows(
            fn () => $this->asActor($this->newActor(), fn () => $this->dispatch(new LeaveInboxCommand($inbox->id))),
            InboxRefused::class,
        );
    }
}
