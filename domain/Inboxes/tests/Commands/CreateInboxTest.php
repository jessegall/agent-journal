<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Events\InboxCreated;
use Domain\Inboxes\Events\InboxMemberAdded;
use Domain\Inboxes\Exceptions\InboxRefused;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(CreateInboxCommand::class)]
final class CreateInboxTest extends EngineTestCase
{
    public function test_an_inbox_is_made_with_its_first_members(): void
    {
        $this->recordEvents();
        $member = KeyedActor::fresh();

        $inbox = $this->dispatch(new CreateInboxCommand($this->actor()->getKey(), new CreateInboxData('Team'), [$member->getKey()]));

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Team']);
        $this->assertDatabaseHas('inbox_members', ['inbox_id' => $inbox->id, 'actor_key' => $member->getKey()]);
        $this->assertRaised(InboxCreated::class);
        $this->assertRaised(InboxMemberAdded::class);
    }

    public function test_a_member_named_twice_rolls_the_inbox_back(): void
    {
        $member = KeyedActor::fresh();
        $command = new CreateInboxCommand($this->actor()->getKey(), new CreateInboxData('Team'), [$member->getKey(), $member->getKey()]);

        $this->assertThrows(fn () => $this->dispatch($command), InboxRefused::class);
        $this->assertDatabaseCount('inboxes', 0);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
