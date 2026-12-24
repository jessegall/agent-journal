<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\GiveInbox\GiveInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxGiven;
use Domain\Core\Inboxes\InboxFilters;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(GiveInboxCommand::class)]
final class GiveInboxTest extends EngineTestCase
{
    public function test_the_new_owner_may_change_the_inbox_and_takes_part_once_also_when_already_a_member(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        [$owner, $member, $stranger] = [$this->newActor(), $this->newActor(), $this->newActor()];

        $this->recordEvents();

        foreach ([$member, $stranger] as $newOwner) {
            $inbox = $inboxes->createFor($owner, 'Talk', [$owner, $member]);

            $this->dispatch(new GiveInboxCommand($inbox->id, $newOwner->actorId()));

            $this->assertTrue($inboxes->exists(InboxFilters::changeableBy($newOwner)->only($inbox->id)));
            $this->assertFalse($inboxes->exists(InboxFilters::changeableBy($owner)->only($inbox->id)));
            $this->assertDatabaseHas('inbox_members', ['inbox_id' => $inbox->id, 'actor_id' => $newOwner->actorId()]);
        }

        $this->assertRaisedTimes(InboxGiven::class, 2);
    }
}
