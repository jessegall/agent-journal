<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\OpenDirectInbox\OpenDirectInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(OpenDirectInboxCommand::class)]
final class OpenDirectInboxTest extends EngineTestCase
{
    public function test_a_second_first_message_finds_the_inbox_the_first_made(): void
    {
        $actorId = $this->newActor()->actorId();
        $otherId = $this->newActor()->actorId();

        $first = $this->dispatch(new OpenDirectInboxCommand(CreateInboxData::new('Ada and Bo'), [$actorId, $otherId]));
        $second = $this->dispatch(new OpenDirectInboxCommand(CreateInboxData::new('Bo and Ada'), [$otherId, $actorId]));

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('inboxes', 1);
    }

    public function test_a_room_with_a_third_member_is_not_their_direct_inbox(): void
    {
        $actorId = $this->newActor()->actorId();
        $otherId = $this->newActor()->actorId();
        $room = $this->dispatch(
            new CreateInboxCommand(CreateInboxData::new('Team'), [$actorId, $otherId, $this->newActor()->actorId()]),
        );

        $direct = $this->dispatch(new OpenDirectInboxCommand(CreateInboxData::new('Ada and Bo'), [$actorId, $otherId]));

        $this->assertNotSame($room->id, $direct->id);
    }
}
