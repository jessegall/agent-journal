<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChangeInboxAccessCommand::class)]
final class ChangeInboxAccessTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_reads_along_and_takes_part_again(): void
    {
        $member = $this->newActor();
        $inbox = $this->inboxWith($member);

        $this->recordEvents();

        foreach ([InboxAccess::Read, InboxAccess::Full] as $access) {
            $this->dispatch(new ChangeInboxAccessCommand($inbox->id, $member->actorId(), $access));

            $this->assertDatabaseHas('inbox_members', [
                'inbox_id' => $inbox->id,
                'actor_id' => $member->actorId(),
                'access' => $access->value,
            ]);
        }

        $this->assertRaisedTimes(InboxMemberUpdated::class, 2);
    }

    public function test_someone_who_takes_no_part_has_no_access_to_change(): void
    {
        $inbox = $this->inboxWith($this->newActor());
        $stranger = $this->newActor();

        $this->assertThrows(
            fn () => $this->dispatch(
                new ChangeInboxAccessCommand($inbox->id, $stranger->actorId(), InboxAccess::Full),
            ),
            ModelNotFoundException::class,
        );
    }
}
