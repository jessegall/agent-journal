<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(AddInboxMemberCommand::class)]
final class AddInboxMemberTest extends EngineTestCase
{
    public function test_an_actor_is_added(): void
    {
        $inbox = $this->inboxWith();
        $member = KeyedActor::fresh();
        $this->recordEvents();

        $this->dispatch(new AddInboxMemberCommand($inbox->id, $member->getKey()));

        $this->assertDatabaseHas('inbox_members', ['inbox_id' => $inbox->id, 'actor_id' => $member->getKey()]);
        $this->assertRaised(InboxMemberAdded::class, fn (InboxMemberAdded $event) => $event->memberId === $member->getKey());
    }

    public function test_a_member_is_not_added_twice(): void
    {
        $member = KeyedActor::fresh();
        $inbox = $this->inboxWith($member);

        $this->assertThrows(
            fn () => $this->dispatch(new AddInboxMemberCommand($inbox->id, $member->getKey())),
            InboxRefused::class,
        );
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
