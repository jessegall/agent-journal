<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(UpdateInboxMemberCommand::class)]
final class UpdateInboxMemberTest extends EngineTestCase
{
    public function test_the_member_hides_the_inbox_and_shows_it_again(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $this->recordEvents();

        $this->dispatch(new UpdateInboxMemberCommand($actor->getKey(), $inbox->id, UpdateInboxMemberData::from(['isHidden' => true])));
        $this->assertDatabaseHas('inbox_members', ['actor_id' => $actor->getKey(), 'is_hidden' => true]);

        $this->dispatch(new UpdateInboxMemberCommand($actor->getKey(), $inbox->id, UpdateInboxMemberData::from(['isHidden' => false])));
        $this->assertDatabaseHas('inbox_members', ['actor_id' => $actor->getKey(), 'is_hidden' => false]);
        $this->assertRaised(InboxMemberUpdated::class);
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $owner = $this->actor();
        $inbox = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$owner]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->dispatch(new UpdateInboxMemberCommand($stranger->getKey(), $inbox->id, UpdateInboxMemberData::from(['isHidden' => true])));
    }
}
