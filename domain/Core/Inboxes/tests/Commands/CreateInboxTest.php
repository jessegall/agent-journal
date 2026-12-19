<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Events\InboxCreated;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;

#[CommandTest(CreateInboxCommand::class)]
final class CreateInboxTest extends EngineTestCase
{
    public function test_an_inbox_is_made_with_its_first_members(): void
    {
        $this->recordEvents();

        $member = $this->newActor();

        $inbox = $this->dispatch(
            new CreateInboxCommand(CreateInboxData::from(['label' => 'Team']), [$member->getKey()]),
        );

        $this->assertDatabaseHas('inboxes', [
            'id' => $inbox->id,
            'label' => 'Team',
        ]);

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $member->getKey(),
        ]);

        $this->assertRaised(InboxCreated::class);
        $this->assertRaised(InboxMemberAdded::class);
    }

    public function test_a_member_named_twice_rolls_the_inbox_back(): void
    {
        $member = $this->newActor();

        $command = new CreateInboxCommand(CreateInboxData::from(['label' => 'Team']), [
            $member->getKey(),
            $member->getKey(),
        ]);

        $this->assertThrows(fn () => $this->dispatch($command), InboxRefused::class);
        $this->assertDatabaseCount('inboxes', 0);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesApi::class)->create(label: 'Team', members: $members);
    }
}
