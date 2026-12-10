<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Events\InboxMemberRemoved;
use Domain\Inboxes\Exceptions\InboxRefused;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(RemoveInboxMemberCommand::class)]
final class RemoveInboxMemberTest extends EngineTestCase
{
    public function test_a_member_is_removed(): void
    {
        $member = KeyedActor::fresh();
        $inbox = $this->inboxWith($member);
        $this->recordEvents();

        $this->dispatch(new RemoveInboxMemberCommand($this->actor()->getKey(), $inbox->id, $member->getKey()));

        $this->assertDatabaseMissing('inbox_members', ['actor_key' => $member->getKey()]);
        $this->assertRaised(InboxMemberRemoved::class);
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->inboxWith();

        $this->assertThrows(
            fn () => $this->dispatch(new RemoveInboxMemberCommand($this->actor()->getKey(), $inbox->id, KeyedActor::fresh()->getKey())),
            InboxRefused::class,
        );
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
